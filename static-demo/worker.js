// Sheerline fast preview: serves the static snapshot and answers the quote form's public API
// (/wp-json/sheerline/v1/area, calendar, slots, requests) with the same rules as the plugin.
// Nothing is stored and no email is sent: it is a demo. The full WordPress build runs in Playground.
import data from './data.json';

const S = {
	windows: ['08:00-10:00', '10:00-12:00', '13:00-15:00', '15:00-17:00'],
	crews: 3, openDays: [1, 2, 3, 4, 5, 6], windowDays: 45, leadDays: 2,
	story: { 1: 1, 2: 1.18, 3: 1.35 }, bundleMin: 3, bundlePct: 10, minJob: 179, rangePct: 12, tripFee: 35,
	tz: 'America/Los_Angeles',
};

const json = (body, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store' } });
const err = (code, message, status, extra = {}) => json({ code, message, data: { status, ...extra } }, status);

const label = (a, b) => {
	const t = (hm) => { let [h, m] = hm.split(':').map(Number); const ap = h >= 12 ? 'pm' : 'am'; h = h % 12 || 12; return [m ? `${h}:${String(m).padStart(2, '0')}` : `${h}`, ap]; };
	const [ta, pa] = t(a), [tb, pb] = t(b);
	return pa === pb ? `${ta} – ${tb} ${pb}` : `${ta} ${pa} – ${tb} ${pb}`;
};
const WINDOWS = S.windows.map((w) => { const [a, b] = w.split('-'); return { id: w, label: label(a, b) }; });

// Dates are plain YYYY-MM-DD strings handled as UTC midnights.
const todayStr = () => new Intl.DateTimeFormat('en-CA', { timeZone: S.tz }).format(new Date());
const D = (s) => new Date(s + 'T00:00:00Z');
const ymd = (d) => d.toISOString().slice(0, 10);
const addDays = (s, n) => { const d = D(s); d.setUTCDate(d.getUTCDate() + n); return ymd(d); };
const okDate = (s) => /^\d{4}-\d{2}-\d{2}$/.test(s || '') && !isNaN(D(s));

function reason(date) {
	if (!okDate(date)) return 'invalid';
	const t = todayStr();
	if (date < t) return 'past';
	if (date < addDays(t, S.leadDays)) return 'lead';
	if (date > addDays(t, S.windowDays)) return 'beyond';
	if (!S.openDays.includes(D(date).getUTCDay())) return 'closed';
	return '';
}

// A believable, stable booking load per date and window (the real plugin counts stored requests).
function booked(date, win) {
	let h = 2166136261;
	for (const c of date + '|' + win) { h ^= c.charCodeAt(0); h = Math.imul(h, 16777619); }
	const r = ((h >>> 0) % 1000) / 1000;
	const soon = Math.max(0, 1 - (D(date) - D(todayStr())) / 864e5 / 14); // the next two weeks are busier
	const sat = D(date).getUTCDay() === 6 ? 0.25 : 0;
	return Math.min(S.crews, Math.floor(r * (1.6 + soon * 2.4 + sat * 4)));
}

function dayWindows(date) {
	const open = reason(date) === '';
	return WINDOWS.map((w) => { const left = open ? Math.max(0, S.crews - booked(date, w.id)) : 0; return { id: w.id, label: w.label, left, available: left > 0 }; });
}

function calendar(from, days) {
	const total = S.crews * WINDOWS.length;
	const out = [];
	for (let i = 0; i < days; i++) {
		const date = addDays(from, i);
		const why = reason(date);
		let left = 0, state = 'closed';
		if (!why) {
			left = dayWindows(date).reduce((s, w) => s + w.left, 0);
			state = left === 0 ? 'full' : left <= Math.max(2, Math.floor(total * 0.25)) ? 'few' : 'open';
		}
		out.push({ date, state, left, reason: why });
	}
	return out;
}

const areaFor = (zip) => { zip = String(zip || '').replace(/\D/g, ''); return zip.length === 5 ? data.areas.find((a) => a.zips.includes(zip)) || null : null; };

function estimate(lines, stories, extended) {
	const mult = S.story[Math.max(1, Math.min(3, stories | 0))] || 1;
	const items = [];
	let sub = 0;
	for (const l of lines || []) {
		const d = data.services.find((s) => s.id === Number(l.id));
		if (!d) continue;
		const qty = Math.max(d.min, Math.min(d.max, parseInt(l.qty ?? d.qty, 10) || d.qty));
		const amt = Math.round(Math.max(d.from, d.rate * qty) * (d.story ? mult : 1));
		sub += amt;
		items.push({ id: d.id, title: d.title, qty, unit: d.unit, amount: amt });
	}
	const discount = items.length >= S.bundleMin ? Math.round((sub * S.bundlePct) / 100) : 0;
	const trip = extended && items.length ? S.tripFee : 0;
	const total = Math.max(items.length ? S.minJob : 0, sub - discount + trip);
	const r = S.rangePct / 100;
	return { items, subtotal: sub, discount, trip, total, low: Math.floor((total * (1 - r)) / 5) * 5, high: Math.ceil((total * (1 + r)) / 5) * 5 };
}

function request(b) {
	if ((b.company_website || '') !== '') return json({ id: 0, code: 'SL-THANKS' });
	const lines = Array.isArray(b.services) ? b.services.filter((l) => l && l.id) : [];
	const zip = String(b.zip || '').replace(/\D/g, '');
	const area = areaFor(zip);
	const e = {};
	if (!lines.length) e.services = 'Choose at least one service.';
	if (zip.length !== 5) e.zip = 'Enter a 5-digit ZIP code.';
	else if (!area) e.zip = 'That ZIP is outside our service area — call us and we will see what we can do.';
	if (String(b.address || '').trim().length < 4) e.address = 'Enter the property address.';
	if (String(b.name || '').trim().length < 2) e.name = 'Enter your name.';
	if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(b.email || ''))) e.email = 'Enter a valid email.';
	if (String(b.phone || '').replace(/\D/g, '').length < 7) e.phone = 'Enter a phone number.';
	if (reason(b.date)) e.date = 'Choose an available date.';
	const w = WINDOWS.find((x) => x.id === b.window);
	if (!w) e.window = 'Choose an arrival window.';
	if (Object.keys(e).length) return err('sl_invalid', 'Please check the highlighted fields.', 422, { fields: e });
	const slot = dayWindows(b.date).find((x) => x.id === b.window);
	if (!slot || !slot.available) return err('sl_full', 'That arrival window was just taken. Please pick another.', 409, { fields: { window: 'Just taken — pick another window.' } });
	const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	const rnd = crypto.getRandomValues(new Uint8Array(5));
	const code = 'SL-' + [...rnd].map((n) => chars[n % chars.length]).join('');
	const dateText = new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'long', day: 'numeric', timeZone: 'UTC' }).format(D(b.date));
	return json({ id: 0, demo: true, code, date: b.date, dateText, window: w.label, estimate: estimate(lines, b.stories, area.extended), area: area.name });
}

export default {
	async fetch(req, env) {
		const url = new URL(req.url);
		const p = url.pathname.replace(/^\/wp-json\/sheerline\/v1\//, '');
		if (p === url.pathname) return env.ASSETS.fetch(req);
		const q = url.searchParams;
		if (req.method === 'GET' && p === 'area') {
			const a = areaFor(q.get('zip'));
			return json({ covered: !!a, area: a ? a.name : '', extended: a ? a.extended : false, eta: a ? a.eta : '', tripFee: a && a.extended ? S.tripFee : 0 });
		}
		if (req.method === 'GET' && p === 'calendar') {
			const from = okDate(q.get('from')) ? q.get('from') : todayStr();
			const days = Math.max(7, Math.min(62, parseInt(q.get('days') || '42', 10) || 42));
			return json(calendar(from, days));
		}
		if (req.method === 'GET' && p === 'slots') {
			const date = q.get('date');
			if (!okDate(date)) return err('sl_date', 'Bad date', 400);
			return json({ date, reason: reason(date), windows: dayWindows(date) });
		}
		if (req.method === 'POST' && p === 'requests') {
			let b = {};
			try { b = await req.json(); } catch (e) { /* empty body */ }
			return request(b);
		}
		if (req.method === 'POST' && p === 'estimate') {
			let b = {};
			try { b = await req.json(); } catch (e) { /* empty body */ }
			const a = areaFor(b.zip);
			return json(estimate(b.services, b.stories, a ? a.extended : false));
		}
		return err('rest_no_route', 'No route was found matching the URL and request method.', 404);
	},
};
