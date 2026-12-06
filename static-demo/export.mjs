// Static snapshot of a running WordPress site, for an instant-loading demo.
// Usage: node export.mjs <base-url> <out-dir> [extra-path ...]
// Crawls the sitemap, saves each page as <path>/index.html, downloads every local asset the pages,
// stylesheets and inline JSON reference, and rewrites absolute URLs to root-relative ones.
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = (process.argv[2] || 'http://127.0.0.1:9404').replace(/\/$/, '');
const OUT = path.resolve(process.argv[3] || 'public');
const EXTRA = process.argv.slice(4);
// Playground's CLI logs every first visit in as admin; this cookie skips that, so pages render logged out.
const H = { Cookie: 'playground_auto_login_already_happened=1' };

const esc = (s) => s.replace(/[.*+?^${}()|[\]\\/]/g, '\\$&');
const host = BASE.replace(/^https?:\/\//, '');
const reAbs = new RegExp(`https?:(?:\\\\?/){2}${esc(host)}((?:\\\\?/)[^"'\\s)<>&]*)?`, 'g');

async function get(u) {
	const r = await fetch(u, { headers: H, redirect: 'manual' });
	return r;
}

function outFile(urlPath) {
	let p = decodeURIComponent(urlPath.split(/[?#]/)[0]);
	if (p.endsWith('/')) p += 'index.html';
	return path.join(OUT, p);
}

function rewrite(text) {
	// http://host/x  and JSON-escaped http:\/\/host\/x  →  /x
	return text.replace(reAbs, (m, rest) => rest || '/');
}

const assets = new Set();
function collect(text, from = '/') {
	for (const m of text.matchAll(reAbs)) {
		const p = (m[1] || '/').replace(/\\\//g, '/');
		if (/^\/wp-(content|includes)\//.test(p)) assets.add(p.split(/[?#]/)[0]);
	}
	// Relative url(...) inside stylesheets.
	for (const m of text.matchAll(/url\(\s*['"]?([^'")]+)['"]?\s*\)/g)) {
		const u = m[1];
		if (/^(data:|https?:|#)/.test(u)) continue;
		const abs = new URL(u, 'http://x' + from).pathname;
		if (/^\/wp-(content|includes)\//.test(abs)) assets.add(abs);
	}
	for (const m of text.matchAll(/(?:src|href|srcset)=["']([^"']+)["']/g)) {
		for (const part of m[1].split(',')) {
			const u = part.trim().split(/\s+/)[0];
			if (u.startsWith('/wp-')) assets.add(u.split(/[?#]/)[0]);
		}
	}
}

// 1. Page list from the sitemap.
const pages = new Set(['/', ...EXTRA]);
const idx = await (await get(BASE + '/wp-sitemap.xml')).text();
for (const sm of idx.matchAll(/<loc>([^<]+)<\/loc>/g)) {
	const x = await (await get(sm[1])).text();
	for (const l of x.matchAll(/<loc>([^<]+)<\/loc>/g)) pages.add(new URL(l[1]).pathname);
}

// 2. Pages.
const injFile = path.join(path.dirname(fileURLToPath(import.meta.url)), 'inject.html');
const inject = fs.existsSync(injFile) ? fs.readFileSync(injFile, 'utf8') : '';
fs.rmSync(OUT, { recursive: true, force: true });
for (const p of pages) {
	const r = await get(BASE + p);
	if ([301, 302, 307, 308].includes(r.status)) {
		// Same-site redirect (e.g. a sitemap URL that WordPress canonicalises): crawl the target instead.
		const to = new URL(r.headers.get('location') || '', BASE + p);
		if (to.host === host && !pages.has(to.pathname)) pages.add(to.pathname);
		continue;
	}
	if (r.status !== 200) { console.warn('skip', r.status, p); continue; }
	let html = await r.text();
	collect(html, p);
	// Follow internal links too: archives and other pages the sitemap leaves out.
	for (const m of html.matchAll(new RegExp(`href=["']https?://${esc(host)}(/[^"'#?]*)["']`, 'g'))) {
		const lp = m[1];
		if (/^\/(wp-admin|wp-login|wp-json|feed|comments|xmlrpc)|\/feed\/$|\.[a-z0-9]{2,5}$/i.test(lp) || /\/page\/\d+\/$/.test(lp)) continue;
		pages.add(lp.endsWith('/') ? lp : lp + '/');
	}
	html = rewrite(html)
		.replace(/<link rel=['"]dns-prefetch['"] href=['"]\/\/[^'"]*['"] \/>\s*/g, '')
		.replace(/<link rel=["'](EditURI|wlwmanifest|alternate|https:\/\/api\.w\.org\/)["'][^>]*>\s*/g, '')
		.replace('</body>', inject + '</body>');
	const f = outFile(p);
	fs.mkdirSync(path.dirname(f), { recursive: true });
	fs.writeFileSync(f, html);
	console.log('page', p);
}
// 404 page.
{
	const r = await get(BASE + '/this-page-does-not-exist-404/');
	let html = await r.text();
	collect(html);
	fs.writeFileSync(path.join(OUT, '404.html'), rewrite(html).replace('</body>', inject + '</body>'));
}

// Data the Worker needs (optional build-data.mjs next to this script): saved as data.json with
// root-relative URLs, and any images it points to are downloaded with the other assets.
{
	const here = path.dirname(fileURLToPath(import.meta.url));
	const bd = path.join(here, 'build-data.mjs');
	if (fs.existsSync(bd)) {
		const build = (await import('file:///' + bd.replace(/\\/g, '/'))).default;
		const txt = JSON.stringify(await build(BASE, (u) => get(u.startsWith('http') ? u : BASE + u).then((r) => r.json())), null, 1);
		collect(txt);
		fs.writeFileSync(path.join(here, 'data.json'), rewrite(txt));
		console.log('data.json written');
	}
}

// 3. Assets (CSS is scanned again for fonts and images it references).
const done = new Set();
let bytes = 0;
while (done.size < assets.size) {
	for (const a of [...assets]) {
		if (done.has(a)) continue;
		done.add(a);
		const r = await get(BASE + a);
		if (r.status !== 200) { console.warn('asset', r.status, a); continue; }
		let buf = Buffer.from(await r.arrayBuffer());
		if (/\.(css|js|json|svg|html)$/.test(a)) {
			const t = buf.toString('utf8');
			collect(t, a);
			buf = Buffer.from(rewrite(t));
		}
		const f = outFile(a);
		fs.mkdirSync(path.dirname(f), { recursive: true });
		fs.writeFileSync(f, buf);
		bytes += buf.length;
	}
}
console.log(`${pages.size} pages, ${done.size} assets, ${(bytes / 1048576).toFixed(1)} MB → ${OUT}`);
