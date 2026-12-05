/* Sheerline — site motion system: smooth scroll, preloader, page transitions, text reveals, cursor, magnetics.
   GSAP / Lenis come from a CDN; every effect degrades to plain CSS if they fail, and all of it switches off for reduced motion. */
(() => {
	'use strict';
	const html = document.documentElement;
	const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const gsap = window.gsap;
	const ST = window.ScrollTrigger;
	const store = (k, v) => { try { sessionStorage.setItem(k, v); } catch (e) { /* private mode */ } };

	/* ---------------------------------------------------------------- smooth scroll */
	let lenis = null;
	if (!reduced && window.Lenis) {
		lenis = new window.Lenis({ lerp: 0.095, smoothWheel: true, wheelMultiplier: 0.95 });
		window.sheerlineLenis = lenis;
		if (gsap && ST) {
			gsap.registerPlugin(ST);
			lenis.on('scroll', ST.update);
			gsap.ticker.add((t) => lenis.raf(t * 1000));
			gsap.ticker.lagSmoothing(0);
		} else {
			const raf = (t) => { lenis.raf(t); requestAnimationFrame(raf); };
			requestAnimationFrame(raf);
		}
		// Same-page anchors glide instead of jumping.
		document.addEventListener('click', (e) => {
			const a = e.target.closest('a[href^="#"]');
			if (!a || a.getAttribute('href').length < 2 || a.closest('.wp-block-navigation__container')) return;
			const t = document.getElementById(decodeURIComponent(a.getAttribute('href').slice(1)));
			if (!t) return;
			e.preventDefault();
			lenis.scrollTo(t, { offset: -100, duration: 1.3 });
		});
		// Freeze page scroll while the mobile menu overlay is open.
		new MutationObserver(() => (html.classList.contains('has-modal-open') ? lenis.stop() : lenis.start()))
			.observe(html, { attributes: true, attributeFilter: ['class'] });
	} else if (gsap && ST) {
		gsap.registerPlugin(ST);
	}

	/* ---------------------------------------------------------------- preloader */
	const loaded = new Promise((resolve) => {
		if (html.classList.contains('is-loaded')) { resolve(); return; }
		const pre = $('.sl-preloader');
		const out = $('[data-sl-count-load]');
		if (lenis) lenis.stop();
		const start = performance.now();
		const imgs = $$('img').filter((i) => i.getBoundingClientRect().top < innerHeight * 1.2 && i.loading !== 'lazy');
		let done = 0;
		const total = Math.max(1, imgs.length);
		imgs.forEach((i) => {
			if (i.complete) { done++; return; }
			const ok = () => { done++; };
			i.addEventListener('load', ok, { once: true });
			i.addEventListener('error', ok, { once: true });
		});
		let shown = 0;
		let finished = false;
		const finish = () => {
			if (finished) return;
			finished = true;
			if (out) out.textContent = '100';
			setTimeout(() => {
				html.classList.add('is-loaded');
				store('sheerline-seen', '1');
				if (lenis) lenis.start();
				resolve();
				setTimeout(() => pre && pre.remove(), 1400);
			}, 220);
		};
		const tick = () => {
			if (finished) return;
			const elapsed = performance.now() - start;
			const target = Math.min(100, Math.max((done / total) * 100, 0) * 0.7 + Math.min(elapsed / 1700, 1) * 30);
			shown += (target - shown) * 0.12;
			if (out) out.textContent = String(Math.round(shown));
			if ((shown > 98 || (done >= total && elapsed > 1600)) && elapsed > 1500) finish();
			else requestAnimationFrame(tick);
		};
		requestAnimationFrame(tick);
		setTimeout(finish, 5000); // never hold the page hostage
	});

	/* ---------------------------------------------------------------- page transitions */
	if (html.classList.contains('sl-arriving')) {
		requestAnimationFrame(() => requestAnimationFrame(() => {
			html.classList.add('sl-arrived');
			html.classList.remove('sl-arriving');
			setTimeout(() => html.classList.remove('sl-arrived'), 1000);
		}));
	}
	if (!reduced) {
		document.addEventListener('click', (e) => {
			const a = e.target.closest('a[href]');
			if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
			if (a.target && a.target !== '_self') return;
			if (a.hasAttribute('download') || a.dataset.noTransition !== undefined) return;
			const url = new URL(a.href, location.href);
			if (url.origin !== location.origin) return;
			if (/\/wp-(admin|login)|\.(pdf|ics|zip|jpg|png|webp)$/i.test(url.pathname)) return;
			if (url.pathname === location.pathname && url.search === location.search) return; // hash or same page
			if (a.closest('#wpadminbar')) return;
			e.preventDefault();
			const word = $('.sl-curtain__word');
			if (word) word.textContent = (a.textContent || '').trim().slice(0, 28) || 'Sheerline';
			html.classList.add('is-leaving');
			store('sheerline-leaving', '1');
			setTimeout(() => { location.href = url.href; }, 720);
		});
		addEventListener('pageshow', (e) => {
			if (e.persisted) { html.classList.remove('is-leaving', 'sl-arriving'); }
		});
	}

	/* ---------------------------------------------------------------- header */
	const head = $('.sl-header-wrap');
	if (head) {
		let last = scrollY;
		const bar = document.getElementById('wpadminbar');
		const onScroll = () => {
			const y = scrollY;
			// The WP admin bar scrolls away on phones (absolute) — keep the header glued to whatever is left of it.
			if (bar) head.style.setProperty('--sl-top', Math.max(0, bar.getBoundingClientRect().bottom) + 'px');
			head.classList.toggle('is-solid', y > 40);
			const menuOpen = html.classList.contains('has-modal-open');
			if (!menuOpen && y > 320 && y - last > 4) head.classList.add('is-hidden');
			else if (last - y > 4 || y < 320) head.classList.remove('is-hidden');
			last = y;
		};
		addEventListener('scroll', onScroll, { passive: true });
		onScroll();
		head.addEventListener('focusin', () => head.classList.remove('is-hidden'));
	}

	/* ---------------------------------------------------------------- text splitting helpers */
	// Turns an element's content into word tokens, keeping inline wrappers (em, a, strong) and <br>.
	const tokens = (el) => {
		const out = [];
		const walk = (node, wrap) => {
			node.childNodes.forEach((n) => {
				if (n.nodeType === 3) {
					n.textContent.split(/(\s+)/).forEach((w) => {
						if (!w) return;
						if (/^\s+$/.test(w)) out.push({ space: true });
						else out.push({ word: w, wrap });
					});
				} else if (n.nodeName === 'BR') {
					out.push({ br: true });
				} else if (n.nodeType === 1) {
					walk(n, (inner) => {
						const c = n.cloneNode(false);
						c.innerHTML = inner;
						return wrap ? wrap(c.outerHTML) : c.outerHTML;
					});
				}
			});
		};
		walk(el, null);
		return out;
	};
	const esc = (s) => s.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]));
	const wordHtml = (t) => (t.wrap ? t.wrap(esc(t.word)) : esc(t.word));

	/* ---------------------------------------------------------------- headline line reveal */
	const io = 'IntersectionObserver' in window ? new IntersectionObserver((es) => es.forEach((e) => {
		if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
	}), { rootMargin: '0px 0px -12% 0px' }) : null;

	const splitLines = (el) => {
		if (!el.dataset.hSrc) el.dataset.hSrc = el.innerHTML;
		const probe = document.createElement('div');
		probe.innerHTML = el.dataset.hSrc;
		const toks = tokens(probe);
		// Measure: lay words out as inline-blocks and group by their top offset.
		el.innerHTML = toks.map((t, i) => (t.br ? '<br>' : t.space ? ' ' : `<span class="sl-m" data-i="${i}">${wordHtml(t)}</span>`)).join('');
		const lines = [];
		let top = null;
		let cur = null;
		toks.forEach((t, i) => {
			if (t.br) { cur = null; top = null; return; }
			if (t.space) { if (cur) cur.push(' '); return; }
			const s = el.querySelector(`[data-i="${i}"]`);
			const y = s.offsetTop;
			if (cur === null || Math.abs(y - top) > 4) { cur = []; lines.push(cur); top = y; }
			cur.push(wordHtml(t));
		});
		el.innerHTML = lines.map((l, i) => `<span class="sl-line" style="--l:${i}"><span>${l.join('').trim()}</span></span>`).join(' ');
	};
	const revealEls = $$('.is-style-reveal, [data-reveal]');
	if (revealEls.length && !reduced) {
		const run = () => revealEls.forEach((el) => {
			splitLines(el);
			if (io) io.observe(el); else el.classList.add('is-in');
		});
		(document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(run);
		let w = innerWidth;
		addEventListener('resize', () => {
			if (Math.abs(innerWidth - w) < 40) return;
			w = innerWidth;
			revealEls.forEach((el) => { const was = el.classList.contains('is-in'); splitLines(el); if (was) el.classList.add('is-in'); });
		});
	}

	/* ---------------------------------------------------------------- statement: words light up with scroll */
	const statements = $$('.is-style-statement');
	if (statements.length && !reduced) {
		const sets = statements.map((el) => {
			const toks = tokens(el);
			el.innerHTML = toks.map((t) => (t.br ? '<br>' : t.space ? ' ' : `<span class="sl-w">${wordHtml(t)}</span>`)).join('');
			return { el, words: $$('.sl-w', el) };
		});
		let ticking = false;
		const update = () => {
			ticking = false;
			sets.forEach(({ el, words }) => {
				const r = el.getBoundingClientRect();
				if (r.bottom < -200 || r.top > innerHeight + 200) return;
				const p = Math.min(1, Math.max(0, (innerHeight * 0.85 - r.top) / (r.height + innerHeight * 0.35)));
				const lit = Math.round(p * words.length);
				words.forEach((w, i) => w.classList.toggle('is-lit', i < lit));
			});
		};
		addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
		update();
	}

	/* ---------------------------------------------------------------- hero headline: characters rise after the preloader */
	$$('[data-sl-chars]').forEach((el) => {
		if (reduced) { el.classList.add('is-split'); return; }
		const toks = tokens(el);
		el.setAttribute('aria-label', toks.map((t) => (t.word || ' ')).join('').replace(/\s+/g, ' ').trim());
		el.innerHTML = toks.map((t) => {
			if (t.br) return '<br>';
			if (t.space) return ' ';
			const chars = [...t.word].map((c) => `<span class="sl-ch" aria-hidden="true">${esc(c)}</span>`).join('');
			return `<span class="sl-word">${t.wrap ? t.wrap(chars) : chars}</span>`;
		}).join('');
		const chars = $$('.sl-ch', el);
		if (gsap) gsap.set(chars, { yPercent: 115, rotate: 6, opacity: 0, filter: 'blur(8px)' });
		el.classList.add('is-split');
		loaded.then(() => {
			const delay = html.classList.contains('sl-seen') ? 0.25 : 0.55;
			if (gsap) {
				gsap.to(chars, { yPercent: 0, rotate: 0, opacity: 1, filter: 'blur(0px)', duration: 1.25, ease: 'expo.out', stagger: 0.028, delay, clearProps: 'filter,willChange' });
				const rest = $$('.sl-hero__eyebrow, .sl-hero__row, .sl-hero__live', el.closest('[data-sl-hero]') || document);
				gsap.from(rest, { y: 30, opacity: 0, duration: 1.2, ease: 'expo.out', stagger: 0.1, delay: delay + 0.45 });
			}
		});
	});

	/* ---------------------------------------------------------------- scramble (eyebrows) */
	const glyphs = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ·—/';
	const scramble = (el) => {
		const final = el.dataset.hFinal || el.textContent;
		el.dataset.hFinal = final;
		let frame = 0;
		const len = final.length;
		const step = () => {
			frame++;
			const revealed = Math.floor(frame / 1.6);
			el.textContent = [...final].map((c, i) => (i < revealed || c === ' ' ? c : glyphs[(Math.random() * glyphs.length) | 0])).join('');
			if (revealed < len) requestAnimationFrame(step);
		};
		step();
	};
	if (!reduced) {
		$$('[data-sl-scramble]').forEach((el) => {
			el.setAttribute('aria-label', el.textContent);
			loaded.then(() => {
				if (!io) return scramble(el);
				const o = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { scramble(el); o.disconnect(); } }));
				o.observe(el);
			});
		});
	}

	/* ---------------------------------------------------------------- image parallax (block style) */
	const par = $$('.is-style-parallax img');
	if (par.length && !reduced) {
		let ticking = false;
		const update = () => {
			ticking = false;
			par.forEach((img) => {
				const r = img.parentElement.getBoundingClientRect();
				if (r.bottom < 0 || r.top > innerHeight) return;
				const p = (r.top + r.height / 2 - innerHeight / 2) / innerHeight;
				img.style.transform = `translate3d(0, ${(p * -9).toFixed(2)}%, 0) scale(1.16)`;
			});
		};
		addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
		update();
	}

	/* ---------------------------------------------------------------- cursor */
	const cursor = $('.sl-cursor');
	if (cursor && fine && !reduced) {
		const label = $('.sl-cursor__label', cursor);
		let x = innerWidth / 2;
		let y = innerHeight / 2;
		let cx = x;
		let cy = y;
		addEventListener('mousemove', (e) => {
			x = e.clientX; y = e.clientY;
			cursor.classList.add('is-visible');
		}, { passive: true });
		document.addEventListener('mouseleave', () => cursor.classList.remove('is-visible'));
		const loop = () => {
			cx += (x - cx) * 0.2;
			cy += (y - cy) * 0.2;
			cursor.style.transform = `translate3d(${cx.toFixed(1)}px, ${cy.toFixed(1)}px, 0)`;
			requestAnimationFrame(loop);
		};
		loop();
		document.addEventListener('mouseover', (e) => {
			const lab = e.target.closest('[data-cursor]');
			const hov = e.target.closest('a, button, summary, label, select, input, textarea, [role="button"]');
			cursor.classList.toggle('is-label', !!lab);
			cursor.classList.toggle('is-hover', !lab && !!hov);
			if (lab) label.textContent = lab.dataset.cursor;
		});
	}

	/* ---------------------------------------------------------------- magnetic buttons */
	if (fine && !reduced) {
		$$('[data-magnetic], .wp-block-button__link, .sl-nav__cta .wp-block-navigation-item__content').forEach((b) => {
			const s = b.hasAttribute('data-magnetic') ? 0.32 : 0.2;
			b.addEventListener('mousemove', (e) => {
				const r = b.getBoundingClientRect();
				const dx = e.clientX - (r.left + r.width / 2);
				const dy = e.clientY - (r.top + r.height / 2);
				b.style.transform = `translate(${(dx * s).toFixed(1)}px, ${(dy * s).toFixed(1)}px)`;
			});
			b.addEventListener('mouseleave', () => { b.style.transform = ''; });
		});
	}

	/* ---------------------------------------------------------------- marquee speeds up with scroll velocity */
	const tracks = $$('.sl-marquee__track');
	if (tracks.length && !reduced && tracks[0].getAnimations) {
		let lastY = scrollY;
		let rate = 1;
		const loop = () => {
			const v = Math.abs(scrollY - lastY);
			lastY = scrollY;
			const target = 1 + Math.min(v / 6, 5);
			rate += (target - rate) * 0.08;
			tracks.forEach((t) => t.getAnimations().forEach((a) => { a.playbackRate = rate; }));
			requestAnimationFrame(loop);
		};
		loop();
	}

	/* ---------------------------------------------------------------- footer word fills as you reach the bottom */
	const fw = $('.sl-footer__word span');
	if (fw) {
		const update = () => {
			const r = fw.getBoundingClientRect();
			const p = Math.min(1, Math.max(0, (innerHeight - r.top) / (r.height + innerHeight * 0.25)));
			fw.style.setProperty('--fill', reduced ? '100%' : (p * 100).toFixed(1) + '%');
		};
		addEventListener('scroll', update, { passive: true });
		update();
	}

	if (ST) loaded.then(() => setTimeout(() => ST.refresh(), 300));
})();
