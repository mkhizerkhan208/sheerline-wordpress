/* Sheerline Core — front-end behaviour for the dynamic blocks (no dependencies). */
(() => {
	'use strict';
	const D = window.SheerlineData || {};
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const money = (n) => '$' + Math.round(n).toLocaleString('en-US');
	const api = (path, opts) => fetch(D.api + path, opts).then(async (r) => {
		const j = await r.json().catch(() => ({}));
		if (!r.ok) { const e = new Error(j.message || 'Request failed'); e.data = j.data || {}; throw e; }
		return j;
	});

	/* ---------------------------------------------------------------- before / after */
	$$('[data-sl-ba]').forEach((fig) => {
		const range = $('.sl-ba__range', fig);
		if (!range) return;
		const set = (v) => { fig.style.setProperty('--pos', v + '%'); range.value = v; };
		range.addEventListener('input', () => set(range.value));
		let drag = false;
		const move = (e) => {
			const r = fig.getBoundingClientRect();
			set(Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100)).toFixed(1));
		};
		fig.addEventListener('pointerdown', (e) => { if (e.pointerType === 'mouse' || e.target === range) { drag = true; move(e); } });
		addEventListener('pointermove', (e) => { if (drag) move(e); });
		addEventListener('pointerup', () => { drag = false; });
		set(50);
		// A small nudge when it scrolls into view, so people know it moves.
		if (!reduced && 'IntersectionObserver' in window) {
			const io = new IntersectionObserver(([en]) => {
				if (!en.isIntersecting) return;
				io.disconnect();
				let t = 0;
				const tick = () => { t += 0.025; set((50 + Math.sin(t * Math.PI * 2) * 14 * (1 - t)).toFixed(1)); if (t < 1) requestAnimationFrame(tick); else set(50); };
				setTimeout(() => requestAnimationFrame(tick), 300);
			}, { threshold: 0.6 });
			io.observe(fig);
		}
	});

	/* ---------------------------------------------------------------- counters */
	const counters = $$('[data-count]');
	if (counters.length) {
		const run = (el) => {
			const to = parseFloat(el.dataset.count) || 0;
			if (reduced || to === 0) { el.textContent = to.toLocaleString('en-US'); return; }
			const t0 = performance.now();
			const tick = (now) => {
				const p = Math.min(1, (now - t0) / 1600);
				el.textContent = Math.round(to * (1 - Math.pow(1 - p, 4))).toLocaleString('en-US');
				if (p < 1) requestAnimationFrame(tick);
			};
			requestAnimationFrame(tick);
		};
		const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { run(e.target); io.unobserve(e.target); } }), { threshold: 0.6 });
		counters.forEach((c) => { c.textContent = '0'; io.observe(c); });
	}

	/* ---------------------------------------------------------------- process line */
	$$('[data-sl-steps]').forEach((ol) => {
		const fill = $('.sl-steps__line i', ol);
		const steps = $$('.sl-step', ol);
		const update = () => {
			const r = ol.getBoundingClientRect();
			const p = Math.max(0, Math.min(1, (innerHeight * 0.8 - r.top) / (r.height + innerHeight * 0.3)));
			if (fill) fill.style.transform = `scaleX(${reduced ? 1 : p})`;
			steps.forEach((s, i) => s.classList.toggle('is-on', reduced || p > i / steps.length + 0.05));
		};
		addEventListener('scroll', update, { passive: true });
		update();
	});

	/* ---------------------------------------------------------------- map + ZIP check */
	const maps = [];
	$$('[data-sl-map]').forEach((el) => {
		let cfg;
		try { cfg = JSON.parse(el.dataset.slMap); } catch (e) { return; }
		const init = () => {
			if (!window.L || el._map) return;
			const map = window.L.map(el, { scrollWheelZoom: false, zoomControl: true, attributionControl: true }).setView([cfg.base.lat, cfg.base.lng], cfg.zoom || 11);
			window.L.tileLayer(D.tiles, { attribution: D.attrib, subdomains: 'abcd', maxZoom: 19 }).addTo(map);
			const layers = {};
			const pts = [];
			cfg.areas.forEach((a) => {
				const c = window.L.circle([a.lat, a.lng], {
					radius: a.radius * 1609.34,
					color: a.extended ? '#5f7177' : '#0b7189',
					weight: 1.5,
					dashArray: a.extended ? '5 6' : null,
					fillColor: a.extended ? '#a9b8bc' : '#5fd4e6',
					fillOpacity: a.extended ? 0.12 : 0.2,
				}).addTo(map);
				c.bindTooltip(`<strong>${a.name}</strong><br>${a.zips.join(', ')}${a.extended ? '<br>Extended area' : ''}`, { direction: 'top', sticky: true });
				layers[a.name] = c;
				pts.push([a.lat, a.lng]);
			});
			const icon = window.L.divIcon({ className: 'sl-pin', html: '<span></span>', iconSize: [22, 22], iconAnchor: [11, 11] });
			window.L.marker([cfg.base.lat, cfg.base.lng], { icon, keyboard: false }).addTo(map).bindTooltip(cfg.base.label, { direction: 'right' });
			if (pts.length > 1) map.fitBounds(window.L.latLngBounds(pts).pad(0.25));
			el._map = map;
			maps.push({ el, map, layers });
		};
		if ('IntersectionObserver' in window) {
			const io = new IntersectionObserver(([en]) => { if (en.isIntersecting) { io.disconnect(); init(); } }, { rootMargin: '300px' });
			io.observe(el);
		} else init();
	});

	const highlight = (name) => {
		maps.forEach(({ map, layers }) => {
			Object.entries(layers).forEach(([n, l]) => l.setStyle({ weight: n === name ? 3 : 1.5 }));
			if (layers[name]) map.flyTo(layers[name].getLatLng(), 12, { duration: reduced ? 0 : 1 });
		});
		$$('.sl-towns li').forEach((li) => li.classList.toggle('is-hit', li.dataset.town === name));
	};

	$$('[data-sl-zip]').forEach((form) => {
		const out = $('.sl-zip__out', form);
		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			const zip = (form.zip.value || '').replace(/\D/g, '');
			form.classList.remove('is-yes', 'is-no');
			if (zip.length !== 5) { out.textContent = 'Enter a 5-digit ZIP code.'; form.classList.add('is-no'); return; }
			out.textContent = 'Checking…';
			try {
				const r = await api('area?zip=' + zip);
				if (r.covered) {
					form.classList.add('is-yes');
					out.innerHTML = `Yes — <strong>${r.area}</strong> is ${r.extended ? 'an extended area (+' + money(r.tripFee) + ' trip fee)' : 'in our core area'}. ${r.eta ? r.eta + '. ' : ''}<a href="/quote/">Get your estimate →</a>`;
					highlight(r.area);
				} else {
					form.classList.add('is-no');
					out.innerHTML = `Not on our regular routes yet. Call <a href="tel:${(D.phone || '').replace(/[^0-9+]/g, '')}">${D.phone}</a> — for larger jobs we often can.`;
				}
			} catch (err) {
				out.textContent = 'Could not check right now — please try again.';
			}
		});
	});

	/* ---------------------------------------------------------------- quote / booking */
	$$('[data-sl-quote]').forEach((root) => {
		let cfg;
		try { cfg = JSON.parse(root.dataset.slQuote); } catch (e) { return; }
		const R = D.rules || {};
		const form = $('form', root);
		const svc = new Map(cfg.services.map((s) => [String(s.id), s]));
		const st = { step: 1, stories: 1, zip: '', area: null, date: '', window: '', windowLabel: '', month: null };
		const sel = () => $$('input[name="svc"]:checked', form).map((c) => {
			const box = c.closest('.sl-qsvc');
			return { id: Number(c.value), qty: Number($('input[type="range"]', box).value) };
		});

		// Estimate engine (mirrors sheerline_estimate() in PHP; the server recomputes on submit).
		const estimate = () => {
			const mult = st.stories >= 3 ? R.story3 : st.stories === 2 ? R.story2 : 1;
			const items = sel().map((l) => {
				const s = svc.get(String(l.id));
				const amt = Math.round(Math.max(s.from, s.rate * l.qty) * (s.story ? mult : 1));
				return { title: s.title, qty: l.qty, unit: s.unit, amount: amt };
			});
			const sub = items.reduce((a, b) => a + b.amount, 0);
			const discount = items.length >= R.bundleMin ? Math.round((sub * R.bundlePct) / 100) : 0;
			const trip = items.length && st.area && st.area.extended ? R.tripFee : 0;
			const total = items.length ? Math.max(R.minJob, sub - discount + trip) : 0;
			const r = R.rangePct / 100;
			return { items, discount, trip, total, low: Math.floor((total * (1 - r)) / 5) * 5, high: Math.ceil((total * (1 + r)) / 5) * 5 };
		};

		const lowEl = $('[data-est-low]', root), highEl = $('[data-est-high]', root);
		let shownLow = 0, shownHigh = 0;
		const animateTo = (lo, hi) => {
			const fromL = shownLow, fromH = shownHigh, t0 = performance.now();
			const tick = (now) => {
				const p = reduced ? 1 : Math.min(1, (now - t0) / 450);
				const e = 1 - Math.pow(1 - p, 3);
				shownLow = fromL + (lo - fromL) * e;
				shownHigh = fromH + (hi - fromH) * e;
				lowEl.textContent = money(shownLow);
				highEl.textContent = money(shownHigh);
				if (p < 1) requestAnimationFrame(tick);
			};
			requestAnimationFrame(tick);
		};
		const renderEst = () => {
			const e = estimate();
			animateTo(e.low, e.high);
			const lines = $('[data-est-lines]', root);
			lines.innerHTML = e.items.length
				? e.items.map((i) => `<li><span>${i.title}<small>${i.qty.toLocaleString('en-US')} ${i.unit}</small></span><b>${money(i.amount)}</b></li>`).join('')
				: '<li class="is-empty">Choose a service to see a price.</li>';
			const disc = $('[data-est-discount]', root);
			disc.hidden = !e.discount;
			$('dd', disc).textContent = '−' + money(e.discount);
			const trip = $('[data-est-trip]', root);
			trip.hidden = !e.trip;
			$('dd', trip).textContent = '+' + money(e.trip);
			const when = $('[data-est-when]', root);
			when.hidden = !(st.date && st.window);
			if (st.date && st.window) $('dd', when).textContent = `${fmtDate(st.date)}, ${st.windowLabel}`;
			root.classList.toggle('has-est', e.items.length > 0);
		};

		// Services: toggle + quantity sliders.
		$$('.sl-qsvc', form).forEach((box) => {
			const cb = $('input[type="checkbox"]', box);
			const rg = $('input[type="range"]', box);
			const out = $('output', box);
			const sync = () => { box.classList.toggle('is-on', cb.checked); out.textContent = Number(rg.value).toLocaleString('en-US'); rg.style.setProperty('--p', ((rg.value - rg.min) / (rg.max - rg.min)) * 100 + '%'); renderEst(); };
			cb.addEventListener('change', sync);
			rg.addEventListener('input', sync);
			sync();
		});
		$$('input[name="stories"]', form).forEach((r) => r.addEventListener('change', () => { st.stories = Number(r.value); renderEst(); }));

		// ZIP check inline.
		const zipNote = $('[data-zip-note]', form);
		let zipTimer = null;
		form.zip.addEventListener('input', () => {
			form.zip.value = form.zip.value.replace(/\D/g, '').slice(0, 5);
			clearTimeout(zipTimer);
			st.area = null;
			zipNote.textContent = '';
			zipNote.className = 'sl-f__note';
			if (form.zip.value.length !== 5) { renderEst(); return; }
			const checkZip = async () => {
				try {
					const r = await api('area?zip=' + form.zip.value);
					st.area = r.covered ? r : null;
					zipNote.textContent = r.covered ? `✓ ${r.area}${r.extended ? ' · extended area, +' + money(r.tripFee) : ''}` : 'Outside our regular routes — call us.';
					zipNote.classList.add(r.covered ? 'is-yes' : 'is-no');
				} catch (e) { /* ignore */ }
				renderEst();
			};
			st.zipPending = new Promise((res) => { zipTimer = setTimeout(() => checkZip().then(res), 250); });
		});

		// Calendar.
		const grid = $('[data-cal-grid]', root);
		const title = $('[data-cal-title]', root);
		const wins = $('[data-wins]', root);
		const today = new Date(D.today + 'T12:00:00');
		const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
		const fmtDate = (s) => new Date(s + 'T12:00:00').toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
		st.month = new Date(today.getFullYear(), today.getMonth(), 1, 12);
		const loadMonth = async () => {
			const m = st.month;
			title.textContent = m.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
			const start = new Date(m);
			start.setDate(1 - m.getDay());
			grid.innerHTML = '<p class="sl-cal__loading">Loading availability…</p>';
			let days = [];
			try { days = await api(`calendar?from=${ymd(start)}&days=42`); } catch (e) { grid.innerHTML = '<p>Could not load the calendar.</p>'; return; }
			grid.innerHTML = days.map((d) => {
				const dt = new Date(d.date + 'T12:00:00');
				const out = dt.getMonth() !== m.getMonth();
				const dis = d.state === 'closed' || d.state === 'full';
				return `<button type="button" role="gridcell" class="sl-day s-${d.state}${out ? ' is-out' : ''}${d.date === st.date ? ' is-sel' : ''}" data-date="${d.date}" ${dis ? 'disabled' : ''} aria-label="${dt.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' })}${d.state === 'full' ? ', fully booked' : d.state === 'closed' ? ', unavailable' : d.state === 'few' ? ', few windows left' : ''}">${dt.getDate()}</button>`;
			}).join('');
			const prev = $('[data-cal-prev]', root);
			prev.disabled = m.getFullYear() === today.getFullYear() && m.getMonth() === today.getMonth();
			const max = new Date(today); max.setDate(max.getDate() + (D.windowDays || 45));
			$('[data-cal-next]', root).disabled = new Date(m.getFullYear(), m.getMonth() + 1, 1) > max;
		};
		$('[data-cal-prev]', root).addEventListener('click', () => { st.month = new Date(st.month.getFullYear(), st.month.getMonth() - 1, 1, 12); loadMonth(); });
		$('[data-cal-next]', root).addEventListener('click', () => { st.month = new Date(st.month.getFullYear(), st.month.getMonth() + 1, 1, 12); loadMonth(); });
		grid.addEventListener('click', async (e) => {
			const b = e.target.closest('[data-date]');
			if (!b || b.disabled) return;
			$$('.sl-day', grid).forEach((x) => x.classList.toggle('is-sel', x === b));
			st.date = b.dataset.date;
			st.window = '';
			wins.innerHTML = '<p class="sl-wins__empty">Loading arrival windows…</p>';
			try {
				const r = await api('slots?date=' + st.date);
				wins.innerHTML = `<p class="sl-wins__day">${fmtDate(st.date)}</p>` + r.windows.map((w) => `<label class="sl-win${w.available ? '' : ' is-full'}"><input type="radio" name="window" value="${w.id}" ${w.available ? '' : 'disabled'}><span><strong>${w.label}</strong><small>${w.available ? (w.left === 1 ? 'Last crew' : w.left + ' crews free') : 'Taken'}</small></span></label>`).join('');
			} catch (err) { wins.innerHTML = '<p>Could not load windows.</p>'; }
			renderEst();
		});
		wins.addEventListener('change', (e) => {
			if (e.target.name !== 'window') return;
			st.window = e.target.value;
			st.windowLabel = $('strong', e.target.closest('label')).textContent;
			renderEst();
		});

		// Clear a field's error as soon as it is edited.
		form.addEventListener('input', (e) => {
			const n = e.target.name;
			if (!n) return;
			e.target.classList.remove('is-invalid');
			const el = $(`[data-err="${n === 'svc' ? 'services' : n}"]`, root);
			if (el) el.textContent = '';
		});

		// Steps.
		const errs = (map) => {
			$$('[data-err]', root).forEach((el) => { el.textContent = ''; });
			$$('.is-invalid', root).forEach((el) => el.classList.remove('is-invalid'));
			Object.entries(map || {}).forEach(([k, v]) => {
				const el = $(`[data-err="${k}"]`, root);
				if (el) el.textContent = v;
				const inp = form.elements[k];
				if (inp && inp.classList) inp.classList.add('is-invalid');
			});
		};
		const validate = (n) => {
			const e = {};
			if (n === 1 && !sel().length) e.services = 'Choose at least one service.';
			if (n === 2) {
				if (form.zip.value.length !== 5) e.zip = 'Enter a 5-digit ZIP code.';
				else if (!st.area) e.zip = 'That ZIP is outside our service area — call us and we will see what we can do.';
				if (form.address.value.trim().length < 4) e.address = 'Enter the property address.';
			}
			if (n === 3) {
				if (!st.date) e.date = 'Choose a day.';
				else if (!st.window) e.window = 'Choose an arrival window.';
			}
			if (n === 4) {
				if (form.elements.name.value.trim().length < 2) e.name = 'Enter your name.';
				if (form.phone.value.replace(/\D/g, '').length < 7) e.phone = 'Enter a phone number.';
				if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.value.trim())) e.email = 'Enter a valid email.';
			}
			errs(e);
			return !Object.keys(e).length;
		};
		const go = (n) => {
			st.step = n;
			$$('.sl-qstep', form).forEach((f) => { const on = Number(f.dataset.step) === n; f.hidden = !on; f.classList.toggle('is-on', on); });
			$$('[data-step-tab]', root).forEach((t) => { const k = Number(t.dataset.stepTab); t.classList.toggle('is-on', k === n); t.classList.toggle('is-done', k < n); });
			$('[data-back]', form).hidden = n === 1;
			$('[data-next]', form).hidden = n === 4;
			$('[data-submit]', form).hidden = n !== 4;
			if (n === 3 && !grid.children.length) loadMonth();
			const top = root.getBoundingClientRect().top;
			if (top < 0) (window.sheerlineLenis ? window.sheerlineLenis.scrollTo(root, { offset: -100 }) : root.scrollIntoView({ behavior: 'smooth' }));
			const first = $('.sl-qstep.is-on input:not([type=hidden]):not(.sl-hp), .sl-qstep.is-on button', form);
			if (first && n > 1) setTimeout(() => first.focus({ preventScroll: true }), 50);
		};
		$('[data-next]', form).addEventListener('click', async (ev) => {
			const btn = ev.currentTarget;
			if (st.step === 2 && st.zipPending && !st.area && form.zip.value.length === 5) { btn.classList.add('is-busy'); await st.zipPending; btn.classList.remove('is-busy'); }
			if (validate(st.step)) go(st.step + 1);
		});
		$('[data-back]', form).addEventListener('click', () => go(st.step - 1));
		$$('[data-step-tab]', root).forEach((t) => t.addEventListener('click', () => {
			const k = Number(t.dataset.stepTab);
			if (k < st.step) go(k);
		}));

		form.addEventListener('submit', async (e) => {
			e.preventDefault();
			if (!validate(4)) return;
			const btn = $('[data-submit]', form);
			btn.disabled = true;
			btn.classList.add('is-busy');
			const body = {
				services: sel(),
				stories: st.stories,
				property: (form.querySelector('input[name="property"]:checked') || {}).value,
				zip: form.zip.value,
				address: form.address.value,
				date: st.date,
				window: st.window,
				name: form.elements.name.value,
				email: form.email.value,
				phone: form.phone.value,
				notes: form.notes.value,
				contact: (form.querySelector('input[name="contact"]:checked') || {}).value,
				company_website: form.company_website.value,
			};
			try {
				const r = await api('requests', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
				const done = $('.sl-quote__done', root);
				$('[data-done-title]', done).textContent = `See you ${r.dateText}.`;
				$('[data-done-text]', done).textContent = `Arrival ${r.window}${r.area ? ' in ' + r.area : ''}. Estimate ${money(r.estimate.low)} – ${money(r.estimate.high)}. We'll confirm the crew within one business hour.`;
				$('[data-done-code]', done).textContent = r.code;
				const [a, b] = String(body.window).split('-');
				const dt = r.date.replace(/-/g, '');
				const ics = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Sheerline//Visit//EN', 'BEGIN:VEVENT', `UID:${r.code}@sheerline`, `DTSTART:${dt}T${a.replace(':', '')}00`, `DTEND:${dt}T${b.replace(':', '')}00`, `SUMMARY:${D.site} visit (${r.code})`, `LOCATION:${body.address}`, 'END:VEVENT', 'END:VCALENDAR'].join('\r\n');
				$('[data-ics]', done).href = 'data:text/calendar;charset=utf-8,' + encodeURIComponent(ics);
				$('.sl-quote__body', root).hidden = true;
				$('.sl-quote__steps', root).hidden = true;
				done.hidden = false;
				root.classList.add('is-done');
				done.focus();
			} catch (err) {
				const f = (err.data && err.data.fields) || {};
				errs(Object.assign({ form: err.message }, f));
				if (f.window || f.date) { go(3); if (st.date) $(`[data-date="${st.date}"]`, grid)?.click(); }
				else if (f.zip || f.address) go(2);
				else if (f.services) go(1);
			} finally {
				btn.disabled = false;
				btn.classList.remove('is-busy');
			}
		});

		renderEst();
	});
})();
