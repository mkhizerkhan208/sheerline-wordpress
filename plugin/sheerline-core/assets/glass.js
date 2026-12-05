/**
 * Sheerline — glass.
 *
 * mode "hero": the page opens behind a dirty window. A full-screen shader composites a real photograph
 * seen through glass with a grime film (a photographed smudge texture), dust specks (photographed),
 * mineral water-spot rings and dirt streaks (procedural). Rain drops simulated on a 2D canvas
 * (normal-encoded sprites, sliding, merging, leaving trails) refract the photo behind them and cut
 * clean tracks through the grime. Then a squeegee (a small PBR model: brushed-aluminium channel,
 * rubber blade, handle) sweeps across in fanning passes; a mask canvas records exactly what the blade
 * touched, so the crisp photo appears behind it, with a water bead on the blade, a glint along the
 * clean edge and a thin wet sheen that evaporates.
 *
 * mode "rain": rain on clean glass only (page heroes).
 *
 * No WebGL / prefers-reduced-motion → the photo poster stays, nothing animates.
 */
import * as THREE from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const easeInOut = (t) => -(Math.cos(Math.PI * t) - 1) / 2;

function webglOK() {
	try {
		const c = document.createElement('canvas');
		return !!(window.WebGL2RenderingContext && c.getContext('webgl2'));
	} catch (e) {
		return false;
	}
}

function loadTex(loader, url, opts = {}) {
	return new Promise((res) => {
		loader.load(
			url,
			(t) => {
				t.colorSpace = THREE.NoColorSpace;
				t.wrapS = t.wrapT = opts.repeat ? THREE.RepeatWrapping : THREE.ClampToEdgeWrapping;
				t.minFilter = THREE.LinearMipmapLinearFilter;
				t.generateMipmaps = true;
				t.anisotropy = 4;
				res(t);
			},
			undefined,
			() => res(null)
		);
	});
}

/* ---------------------------------------------------------------------------------------------
 * Rain on glass. Water map: R,G = surface normal (x,y), B = thickness, A = coverage.
 * ------------------------------------------------------------------------------------------- */
function dropSprite(size) {
	const c = document.createElement('canvas');
	c.width = c.height = size;
	const ctx = c.getContext('2d');
	const img = ctx.createImageData(size, size);
	for (let y = 0; y < size; y++) {
		for (let x = 0; x < size; x++) {
			const dx = ((x + 0.5) / size) * 2 - 1;
			const dy = ((y + 0.5) / size) * 2 - 1;
			const d = Math.sqrt(dx * dx + dy * dy);
			const i = (y * size + x) * 4;
			if (d >= 1) {
				img.data[i + 3] = 0;
				continue;
			}
			// A drop is flatter on top and heavier at the bottom.
			const h = Math.sqrt(1 - d * d) * (0.75 + 0.25 * (dy + 1) * 0.5);
			img.data[i] = 128 + dx * 127;
			img.data[i + 1] = 128 + dy * 127;
			img.data[i + 2] = clamp(h * 255, 0, 255);
			img.data[i + 3] = clamp((1 - d) / 0.12, 0, 1) * 255;
		}
	}
	ctx.putImageData(img, 0, 0);
	return c;
}

class Rain {
	constructor(w, h) {
		this.sprite = dropSprite(64);
		this.canvas = document.createElement('canvas');
		this.ctx = this.canvas.getContext('2d');
		this.mist = document.createElement('canvas');
		this.mctx = this.mist.getContext('2d');
		this.drops = [];
		this.rate = 10;
		this.mistRate = 60;
		this.acc = 0;
		this.macc = 0;
		this.resize(w, h);
	}

	resize(w, h) {
		this.w = this.canvas.width = this.mist.width = Math.max(2, Math.round(w));
		this.h = this.canvas.height = this.mist.height = Math.max(2, Math.round(h));
		this.k = this.h / 450; // size scale relative to a 900px-tall viewport at half resolution
		this.drops = [];
	}

	spawn(x, y, r) {
		this.drops.push({ x, y, r, v: 0, stick: Math.random() * 1.5, wob: Math.random() * 6.28, trail: 0, last: y });
	}

	seed(n) {
		for (let i = 0; i < n; i++) {
			const big = Math.random() < 0.18;
			this.spawn(Math.random() * this.w, Math.random() * this.h, (big ? 3 + Math.random() * 5 : 0.8 + Math.random() * 2.2) * this.k);
		}
		for (let i = 0; i < 1600; i++) this.mistDot();
	}

	mistDot() {
		const r = (0.5 + Math.random() * 1.3) * this.k;
		this.mctx.drawImage(this.sprite, Math.random() * this.w - r, Math.random() * this.h - r, r * 2, r * 2);
	}

	/** Remove water inside a quad (squeegee sweep). */
	clearQuad(q) {
		const m = this.mctx;
		m.save();
		m.globalCompositeOperation = 'destination-out';
		m.beginPath();
		m.moveTo(q[0][0], q[0][1]);
		for (let i = 1; i < 4; i++) m.lineTo(q[i][0], q[i][1]);
		m.closePath();
		m.fill();
		m.restore();
		this.drops = this.drops.filter((d) => !inQuad(d.x, d.y, q));
	}

	clearCircle(x, y, r) {
		const m = this.mctx;
		m.save();
		m.globalCompositeOperation = 'destination-out';
		m.beginPath();
		m.arc(x, y, r, 0, Math.PI * 2);
		m.fill();
		m.restore();
		this.drops = this.drops.filter((d) => (d.x - x) ** 2 + (d.y - y) ** 2 > r * r);
	}

	update(dt, streak) {
		const k = this.k;
		this.acc += dt * this.rate;
		while (this.acc > 1) {
			this.acc--;
			const r = (Math.random() ** 3 * 7 + 1.2) * k;
			this.spawn(Math.random() * this.w, Math.random() * this.h * 0.9 - this.h * 0.05, r);
		}
		this.macc += dt * this.mistRate;
		while (this.macc > 1) {
			this.macc--;
			this.mistDot();
		}
		const slide = 4.2 * k;
		const born = [];
		for (const d of this.drops) {
			if (d.dead) continue;
			if (d.r > slide) {
				d.stick -= dt;
				if (d.stick <= 0) {
					// Stick-slip: speed rises with size, with random brakes.
					const target = (d.r - slide) * 38 + 18 * k;
					d.v = lerp(d.v, Math.random() < 0.04 ? 0 : target, 0.12);
					if (Math.random() < 0.006) d.stick = Math.random() * 0.6;
				}
			}
			if (d.v > 0.5) {
				d.wob += dt * 3;
				const dy = d.v * dt;
				d.y += dy;
				d.x += Math.sin(d.wob) * 0.25 * k + (Math.random() - 0.5) * 0.6 * k;
				d.trail += dy;
				// Leave little drops behind and wipe the mist along the path.
				if (d.trail > d.r * 1.3) {
					d.trail = 0;
					if (Math.random() < 0.7) {
						const tr = d.r * (0.22 + Math.random() * 0.16);
						born.push({ x: d.x + (Math.random() - 0.5) * d.r * 0.5, y: d.y - d.r * 1.2, r: tr, v: 0, stick: 99, wob: 0, trail: 0, last: d.y });
						d.r = Math.max(slide * 0.9, d.r - tr * 0.06);
					}
				}
				const m = this.mctx;
				m.save();
				m.globalCompositeOperation = 'destination-out';
				m.beginPath();
				m.ellipse(d.x, d.y - dy * 0.5, d.r * 0.8, d.r + dy * 0.5, 0, 0, Math.PI * 2);
				m.fill();
				m.restore();
				if (streak) streak(d.x, d.last, d.y, d.r);
				d.last = d.y;
			}
			if (d.y - d.r * 2 > this.h) d.dead = true;
		}
		// Merge: a moving drop swallows what it touches.
		const movers = this.drops.filter((d) => d.v > 0.5 && !d.dead);
		for (const a of movers) {
			for (const b of this.drops) {
				if (a === b || b.dead || a.dead) continue;
				const dx = a.x - b.x;
				const dy = a.y - b.y;
				const rr = (a.r + b.r) * 0.7;
				if (dx * dx + dy * dy < rr * rr) {
					a.r = Math.min(13 * k, Math.sqrt(a.r * a.r + b.r * b.r * 0.85));
					a.v *= 0.8;
					b.dead = true;
				}
			}
		}
		this.drops = this.drops.filter((d) => !d.dead).concat(born);
		if (this.drops.length > 900) this.drops.splice(0, this.drops.length - 900);
	}

	render(bead) {
		const c = this.ctx;
		c.clearRect(0, 0, this.w, this.h);
		c.drawImage(this.mist, 0, 0);
		for (const d of this.drops) {
			const stretch = 1 + Math.min(0.6, d.v * 0.004);
			const rx = d.r * (1 - (stretch - 1) * 0.25);
			const ry = d.r * stretch;
			c.drawImage(this.sprite, d.x - rx, d.y - ry * 1.1, rx * 2, ry * 2);
		}
		if (bead) bead(c, this.sprite);
	}
}

function inQuad(x, y, q) {
	let inside = false;
	for (let i = 0, j = 3; i < 4; j = i++) {
		const xi = q[i][0], yi = q[i][1], xj = q[j][0], yj = q[j][1];
		if (yi > y !== yj > y && x < ((xj - xi) * (y - yi)) / (yj - yi + 1e-9) + xi) inside = !inside;
	}
	return inside;
}

/* ---------------------------------------------------------------------------------------------
 * Glass shader.
 * ------------------------------------------------------------------------------------------- */
const VERT = /* glsl */ `
	varying vec2 vUv;
	void main() { vUv = uv; gl_Position = vec4(position.xy, 0.0, 1.0); }
`;

const FRAG = /* glsl */ `
	precision highp float;
	uniform sampler2D uImg, uGrime, uDust, uWater, uMask, uWet;
	uniform vec2 uRes, uImgSize, uPar;
	uniform float uTime, uDirt, uHasGrime, uBladeOn, uGlint, uZoom;
	uniform vec2 uB0, uB1, uShadow;
	varying vec2 vUv;

	vec2 cover(vec2 uv) {
		float rs = uRes.x / uRes.y, ri = uImgSize.x / uImgSize.y;
		vec2 s = rs < ri ? vec2(rs / ri, 1.0) : vec2(1.0, ri / rs);
		return (uv - 0.5) * s / uZoom + 0.5 + uPar;
	}
	float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
	vec2 hash2(vec2 p) { return vec2(hash(p), hash(p + 17.17)); }
	float noise(vec2 p) {
		vec2 i = floor(p), f = fract(p);
		vec2 u = f * f * (3.0 - 2.0 * f);
		return mix(mix(hash(i), hash(i + vec2(1, 0)), u.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), u.x), u.y);
	}
	float fbm(vec2 p) { float v = 0.0, a = 0.5; for (int i = 0; i < 5; i++) { v += a * noise(p); p = p * 2.03 + 11.7; a *= 0.5; } return v; }
	// Mineral water spots: dried rings with a faint fill, randomly placed.
	float spots(vec2 p) {
		vec2 i = floor(p), f = fract(p);
		float acc = 0.0;
		for (int y = -1; y <= 1; y++) for (int x = -1; x <= 1; x++) {
			vec2 g = vec2(float(x), float(y));
			vec2 o = hash2(i + g);
			float r = 0.10 + 0.22 * hash(i + g + 7.0);
			float d = length(g + o - f) + (noise((p + g) * 6.0) - 0.5) * 0.05;
			float ring = smoothstep(r, r - 0.03, d) * smoothstep(r - 0.12, r - 0.02, d);
			float fill = smoothstep(r, r - 0.06, d) * 0.35;
			acc += (ring * 0.6 + fill) * step(0.62, hash(i + g + 3.0)) * (0.4 + 0.6 * hash(i + g + 9.0));
		}
		return acc;
	}
	float segDist(vec2 p, vec2 a, vec2 b) {
		vec2 pa = p - a, ba = b - a;
		float h = clamp(dot(pa, ba) / dot(ba, ba), 0.0, 1.0);
		return length(pa - ba * h);
	}

	void main() {
		vec2 uv = vUv;
		float asp = uRes.x / uRes.y;
		vec4 w = texture2D(uWater, uv);
		vec2 n = (w.rg - 0.5) * 2.0; n.y = -n.y;
		float thick = w.b / 255.0 * 255.0 * w.a;
		float wet = texture2D(uWet, uv).r;

		// Drops act as tiny lenses (inverted, magnified, softened); a wet film wobbles slightly.
		vec2 refr = -n * thick * 0.075 + (vec2(noise(uv * 40.0 + uTime * 0.3), noise(uv * 40.0 - uTime * 0.3)) - 0.5) * wet * 0.004;
		vec2 iuv = cover(uv + refr);
		vec3 clean = texture2D(uImg, iuv).rgb;
		clean = mix(clean, texture2D(uImg, iuv, 2.5).rgb, clamp(thick * 0.55, 0.0, 1.0));
		float rim = smoothstep(0.35, 1.0, length(n)) * w.a;
		clean *= 1.0 - rim * 0.35;
		vec3 L = normalize(vec3(-0.45, 0.65, 0.62));
		float spec = pow(max(0.0, dot(normalize(vec3(n * 1.3, 0.55)), L)), 28.0) * w.a;
		float caustic = smoothstep(0.2, 0.0, length(n + vec2(0.0, 0.45))) * thick * 0.25;

		vec3 col = clean;
		if (uHasGrime > 0.5) {
			vec2 guv = vec2(uv.x * asp, uv.y) * 0.62;
			float g = texture2D(uGrime, guv + vec2(0.13, 0.07)).r;
			float g2 = texture2D(uGrime, guv * 0.47 + vec2(0.6, 0.2)).r;
			float dust = 1.0 - texture2D(uDust, guv * 1.6 + vec2(0.31, 0.17)).r;
			float dust2 = 1.0 - texture2D(uDust, guv * 0.9 + vec2(0.7, 0.4)).r;
			float haze = fbm(uv * vec2(3.0 * asp, 3.0));
			float sp = spots(vec2(uv.x * asp, uv.y) * 19.0) + spots(vec2(uv.x * asp, uv.y) * 34.0 + 5.0) * 0.6;
			// Dirt streaks where rain ran down a dusty pane long ago.
			float streak = smoothstep(0.6, 1.0, noise(vec2(uv.x * 70.0 * asp, uv.y * 1.2))) * smoothstep(0.25, 0.85, fbm(vec2(uv.x * 9.0, uv.y * 1.4)));
			float filmAmt = clamp(0.22 + 0.34 * haze + (g - 0.55) * 0.9 + (g2 - 0.5) * 0.4 + (1.0 - uv.y) * 0.08, 0.0, 0.9);
			vec3 film = vec3(0.74, 0.73, 0.69);
			vec3 seen = clean * vec3(0.88, 0.86, 0.80);
			float lum = dot(seen, vec3(0.299, 0.587, 0.114));
			seen = mix(seen, vec3(lum), 0.35);
			vec3 dirty = mix(seen, film, filmAmt);
			dirty += vec3(0.95, 0.92, 0.86) * (dust * 0.38 + dust2 * 0.2 + sp * 0.11 + streak * 0.14);
			dirty *= 1.0 - smoothstep(0.75, 1.0, g) * 0.08;
			// Water on dirty glass dissolves the film a little.
			dirty = mix(dirty, clean, clamp(thick * 0.7 + w.a * 0.12, 0.0, 1.0));
			float m = texture2D(uMask, uv).r;
			// The squeegee edge is crisp; drop-cut tracks are soft (they paint the mask at low alpha).
			m = smoothstep(0.0, 0.85, m);
			// Soft shadow of the blade on the glass.
			float sh = segDist(vec2(uv.x * asp, uv.y), uB0 + uShadow, uB1 + uShadow);
			dirty *= 1.0 - exp(-sh * sh * 900.0) * 0.18 * uBladeOn;
			col = mix(dirty, clean, m * (1.0 - 0.0 * uDirt));
			// Glint: a bright, thin line where the blade has just lifted the dirt.
			float bd = segDist(vec2(uv.x * asp, uv.y), uB0, uB1);
			col += vec3(1.0, 0.99, 0.96) * exp(-bd * bd * 5200.0) * 0.55 * uBladeOn;
			// After the clean: one slow sweep of reflected light across the glass.
			float band = (uv.x * asp * 0.7 + uv.y * 0.55) - uGlint;
			col += vec3(1.0) * exp(-band * band * 60.0) * 0.16 * m * step(0.001, uGlint) * (1.0 - step(2.5, uGlint));
		}
		col += wet * 0.05 * smoothstep(0.3, 1.0, fbm(uv * vec2(2.0, 10.0) + vec2(0.0, uTime * 0.05)));
		col += spec * 0.85 + caustic;
		gl_FragColor = vec4(col, 1.0);
	}
`;

/* ---------------------------------------------------------------------------------------------
 * Squeegee model (local units: blade length = 1, blade along Y, travel along +X, glass at z = 0).
 * ------------------------------------------------------------------------------------------- */
function buildSqueegee() {
	const g = new THREE.Group();
	const alu = new THREE.MeshStandardMaterial({ color: 0xc9ced3, metalness: 1, roughness: 0.28 });
	const rubber = new THREE.MeshStandardMaterial({ color: 0x0d0d0f, metalness: 0, roughness: 0.55 });
	const grip = new THREE.MeshStandardMaterial({ color: 0x1d2226, metalness: 0.1, roughness: 0.62 });
	const steel = new THREE.MeshStandardMaterial({ color: 0xe6e8ea, metalness: 1, roughness: 0.18 });
	const accent = new THREE.MeshStandardMaterial({ color: 0x0e6f8f, metalness: 0.2, roughness: 0.4 });

	// Rubber blade touching the glass.
	const blade = new THREE.Mesh(new THREE.BoxGeometry(0.014, 1.0, 0.03), rubber);
	blade.position.set(0, 0, 0.015);
	g.add(blade);
	// Aluminium channel holding the rubber (rounded with a capsule-ish extrusion).
	const shape = new THREE.Shape();
	const cw = 0.034, ch = 0.06, r = 0.008;
	shape.moveTo(-cw / 2 + r, 0);
	shape.lineTo(cw / 2 - r, 0);
	shape.quadraticCurveTo(cw / 2, 0, cw / 2, r);
	shape.lineTo(cw / 2, ch - r);
	shape.quadraticCurveTo(cw / 2, ch, cw / 2 - r, ch);
	shape.lineTo(-cw / 2 + r, ch);
	shape.quadraticCurveTo(-cw / 2, ch, -cw / 2, ch - r);
	shape.lineTo(-cw / 2, r);
	shape.quadraticCurveTo(-cw / 2, 0, -cw / 2 + r, 0);
	const channel = new THREE.Mesh(new THREE.ExtrudeGeometry(shape, { depth: 0.98, bevelEnabled: false, curveSegments: 6 }), alu);
	// Extrude runs along local z → rotate so it runs along Y, profile in X/Z.
	channel.rotation.set(Math.PI / 2, 0, 0);
	channel.position.set(0, 0.49, 0.022);
	g.add(channel);
	// End clips.
	for (const s of [-1, 1]) {
		const clip = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.02, 0.07), steel);
		clip.position.set(0, s * 0.495, 0.05);
		g.add(clip);
	}
	// Handle: clamp at the middle, ferrule, grip angled back (opposite travel) and toward the viewer.
	const clamp = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.11, 0.05), steel);
	clamp.position.set(0, 0, 0.095);
	g.add(clamp);
	const handle = new THREE.Group();
	handle.position.set(-0.01, 0, 0.11);
	handle.rotation.y = 0.85; // swing toward −X (trailing side) and +Z (toward the viewer)
	const ferrule = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.034, 0.09, 24), steel);
	ferrule.rotation.z = Math.PI / 2;
	ferrule.position.x = 0.0;
	const pts = [];
	for (let i = 0; i <= 20; i++) {
		const t = i / 20;
		pts.push(new THREE.Vector2(0.034 + Math.sin(t * Math.PI) * 0.01 + (t > 0.85 ? (t - 0.85) * 0.12 : 0), t * 0.42));
	}
	const gripMesh = new THREE.Mesh(new THREE.LatheGeometry(pts, 28), grip);
	gripMesh.rotation.z = Math.PI / 2;
	gripMesh.position.x = -0.04;
	const band = new THREE.Mesh(new THREE.CylinderGeometry(0.046, 0.046, 0.02, 28), accent);
	band.rotation.z = Math.PI / 2;
	band.position.x = -0.07;
	handle.add(ferrule, gripMesh, band);
	// Lathe extends along +Y before rotation; after rotation.z it points to −X.
	g.add(handle);
	return g;
}

/* ---------------------------------------------------------------------------------------------
 * Fanning path (CSS px): three passes, turns half outside the viewport so every pixel is covered.
 * ------------------------------------------------------------------------------------------- */
function buildPath(w, h) {
	const R = h * 0.165;
	const rows = [h * 0.17, h * 0.5, h * 0.83];
	const pts = [];
	const line = (x0, y0, x1, y1, n) => { for (let i = 0; i <= n; i++) pts.push([lerp(x0, x1, i / n), lerp(y0, y1, i / n)]); };
	const arc = (cx, cy, a0, a1, n) => { for (let i = 1; i <= n; i++) { const a = lerp(a0, a1, i / n); pts.push([cx + Math.cos(a) * R, cy + Math.sin(a) * R]); } };
	const xr = w * 1.0, xl = 0;
	line(-w * 0.22, rows[0], xr, rows[0], 40);
	arc(xr, (rows[0] + rows[1]) / 2, -Math.PI / 2, Math.PI / 2, 24);
	line(xr, rows[1], xl, rows[1], 40);
	arc(xl, (rows[1] + rows[2]) / 2, -Math.PI / 2, -Math.PI * 1.5, 24);
	line(xl, rows[2], w * 1.25, rows[2], 40);
	const len = [0];
	for (let i = 1; i < pts.length; i++) len.push(len[i - 1] + Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]));
	const total = len[len.length - 1];
	return {
		total,
		at(t) {
			const d = clamp(t, 0, 1) * total;
			let i = 1;
			while (i < len.length - 1 && len[i] < d) i++;
			const f = (d - len[i - 1]) / Math.max(1e-6, len[i] - len[i - 1]);
			const a = pts[i - 1], b = pts[i];
			return { x: lerp(a[0], b[0], f), y: lerp(a[1], b[1], f), dx: b[0] - a[0], dy: b[1] - a[1] };
		},
	};
}

/* ---------------------------------------------------------------------------------------------
 * Controller.
 * ------------------------------------------------------------------------------------------- */
async function initGlass(root) {
	const mode = root.dataset.slGlass;
	const canvas = root.querySelector('canvas');
	if (!canvas) return;
	let tex = {};
	try { tex = JSON.parse(root.dataset.tex || '{}'); } catch (e) {}
	const hero = mode === 'hero';

	const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: false, powerPreference: 'high-performance' });
	renderer.setPixelRatio(Math.min(1.75, devicePixelRatio || 1));
	renderer.outputColorSpace = THREE.SRGBColorSpace;
	renderer.toneMapping = THREE.ACESFilmicToneMapping;
	renderer.toneMappingExposure = 1.05;
	renderer.autoClear = false;

	const loader = new THREE.TextureLoader();
	const [img, grime, dust] = await Promise.all([
		loadTex(loader, tex.image),
		hero ? loadTex(loader, tex.grime, { repeat: true }) : Promise.resolve(null),
		hero ? loadTex(loader, tex.dust, { repeat: true }) : Promise.resolve(null),
	]);
	if (!img) return;

	const rain = new Rain(2, 2);
	const maskC = document.createElement('canvas');
	const mctx = maskC.getContext('2d');
	const wetC = document.createElement('canvas');
	const wctx = wetC.getContext('2d');
	const waterT = new THREE.CanvasTexture(rain.canvas);
	const maskT = new THREE.CanvasTexture(maskC);
	const wetT = new THREE.CanvasTexture(wetC);
	for (const t of [waterT, maskT, wetT]) {
		t.colorSpace = THREE.NoColorSpace;
		t.minFilter = THREE.LinearFilter;
		t.generateMipmaps = false;
	}
	const blank = new THREE.DataTexture(new Uint8Array([255, 255, 255, 255]), 1, 1);
	blank.needsUpdate = true;

	const uniforms = {
		uImg: { value: img },
		uGrime: { value: grime || blank },
		uDust: { value: dust || blank },
		uWater: { value: waterT },
		uMask: { value: maskT },
		uWet: { value: wetT },
		uRes: { value: new THREE.Vector2(1, 1) },
		uImgSize: { value: new THREE.Vector2(img.image.width, img.image.height) },
		uPar: { value: new THREE.Vector2() },
		uTime: { value: 0 },
		uDirt: { value: hero ? 1 : 0 },
		uHasGrime: { value: hero && grime ? 1 : 0 },
		uBladeOn: { value: 0 },
		uGlint: { value: 0 },
		uZoom: { value: 1.04 },
		uB0: { value: new THREE.Vector2() },
		uB1: { value: new THREE.Vector2() },
		uShadow: { value: new THREE.Vector2(0.012, -0.018) },
	};
	const quadScene = new THREE.Scene();
	const quadCam = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
	quadScene.add(new THREE.Mesh(new THREE.PlaneGeometry(2, 2), new THREE.ShaderMaterial({ vertexShader: VERT, fragmentShader: FRAG, uniforms, depthTest: false, depthWrite: false, toneMapped: false })));

	// Squeegee scene (hero only).
	let sq = null, sqScene = null, sqCam = null;
	if (hero) {
		sqScene = new THREE.Scene();
		const pmrem = new THREE.PMREMGenerator(renderer);
		sqScene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
		const key = new THREE.DirectionalLight(0xffffff, 1.6);
		key.position.set(-300, 500, 800);
		sqScene.add(key, new THREE.AmbientLight(0xffffff, 0.25));
		sq = buildSqueegee();
		sq.visible = false;
		sqScene.add(sq);
		sqCam = new THREE.PerspectiveCamera(30, 1, 1, 10000);
	}

	let W = 1, H = 1, S = 0.5, path = null, L = 300;
	function resize() {
		const r = root.getBoundingClientRect();
		W = Math.max(1, r.width);
		H = Math.max(1, r.height);
		renderer.setSize(W, H, false);
		uniforms.uRes.value.set(W, H);
		S = Math.min(0.5, 900 / Math.max(W, H));
		rain.resize(W * S, H * S);
		rain.seed(hero ? 160 : 120);
		maskC.width = wetC.width = Math.round(W * S);
		maskC.height = wetC.height = Math.round(H * S);
		mctx.fillStyle = '#000';
		mctx.fillRect(0, 0, maskC.width, maskC.height);
		if (hero && state === 'done') { mctx.fillStyle = '#fff'; mctx.fillRect(0, 0, maskC.width, maskC.height); }
		if (!hero) { mctx.fillStyle = '#fff'; mctx.fillRect(0, 0, maskC.width, maskC.height); }
		wctx.fillStyle = '#000';
		wctx.fillRect(0, 0, wetC.width, wetC.height);
		maskT.needsUpdate = wetT.needsUpdate = true;
		if (hero) {
			path = buildPath(W, H);
			L = clamp(H * 0.41, 180, 560);
			const dist = H / 2 / Math.tan(THREE.MathUtils.degToRad(15));
			sqCam.aspect = W / H;
			sqCam.position.set(0, 0, dist);
			sqCam.near = dist * 0.2;
			sqCam.far = dist * 3;
			sqCam.updateProjectionMatrix();
		}
	}

	// ---- states: dirty → wiping → done ----
	let state = hero ? 'dirty' : 'rain';
	let wipeT = 0;
	const WIPE = 3.9;
	let prev = null;
	let glintT = 0;
	let doneT = 0;

	const bladeAt = (t) => {
		const p = path.at(t);
		const ang = Math.atan2(p.dy, p.dx);
		const nx = -Math.sin(ang), ny = Math.cos(ang);
		return { x: p.x, y: p.y, ang, a: [p.x - nx * L / 2, p.y - ny * L / 2], b: [p.x + nx * L / 2, p.y + ny * L / 2] };
	};

	function paintSweep(b0, b1) {
		const q = [
			[b0.a[0] * S, b0.a[1] * S], [b0.b[0] * S, b0.b[1] * S],
			[b1.b[0] * S, b1.b[1] * S], [b1.a[0] * S, b1.a[1] * S],
		];
		for (const c of [mctx, wctx]) {
			c.fillStyle = '#fff';
			c.beginPath();
			c.moveTo(q[0][0], q[0][1]);
			for (let i = 1; i < 4; i++) c.lineTo(q[i][0], q[i][1]);
			c.closePath();
			c.fill();
		}
		rain.clearQuad(q);
	}

	function startWipe() {
		if (!hero || state === 'wiping') return;
		if (state === 'done') {
			mctx.fillStyle = '#000';
			mctx.fillRect(0, 0, maskC.width, maskC.height);
			rain.seed(120);
		}
		state = 'wiping';
		wipeT = 0;
		prev = null;
		sq.visible = true;
		root.classList.remove('is-clean');
		root.classList.add('is-wiping');
		rain.rate = 6;
	}

	function finish() {
		state = 'done';
		sq.visible = false;
		uniforms.uBladeOn.value = 0;
		mctx.fillStyle = '#fff';
		mctx.fillRect(0, 0, maskC.width, maskC.height);
		maskT.needsUpdate = true;
		glintT = 0.0001;
		doneT = 0;
		rain.rate = 1.6;
		rain.mistRate = 8;
		root.classList.remove('is-wiping');
		root.classList.add('is-clean');
		document.documentElement.classList.add('sl-hero-clean');
		document.dispatchEvent(new CustomEvent('sheerline:clean'));
		const btn = root.querySelector('[data-sl-replay]');
		if (btn) btn.hidden = false;
	}

	// Pointer wipe (mouse only, so touch still scrolls): a small squeegee stroke under the cursor.
	let lastP = null;
	root.addEventListener('pointermove', (e) => {
		if (!hero || e.pointerType !== 'mouse' || state === 'done') { lastP = null; return; }
		const r = root.getBoundingClientRect();
		const x = e.clientX - r.left, y = e.clientY - r.top;
		if (lastP) {
			const half = 46;
			const b0 = { a: [lastP[0], lastP[1] - half], b: [lastP[0], lastP[1] + half] };
			const b1 = { a: [x, y - half], b: [x, y + half] };
			paintSweep(b0, b1);
		}
		lastP = [x, y];
	});
	root.addEventListener('pointerleave', () => { lastP = null; });
	const replay = root.querySelector('[data-sl-replay]');
	if (replay) replay.addEventListener('click', () => { replay.hidden = true; startWipe(); });

	// Drops sliding down dirty glass leave soft, clean-ish tracks in the grime.
	const streak = hero ? (x, y0, y1, r) => {
		if (state !== 'dirty' && state !== 'wiping') return;
		mctx.strokeStyle = 'rgba(255,255,255,0.22)';
		mctx.lineWidth = r * 1.1;
		mctx.lineCap = 'round';
		mctx.beginPath();
		mctx.moveTo(x, y0);
		mctx.lineTo(x, y1);
		mctx.stroke();
	} : null;

	// A bead of water riding along the rubber blade.
	let curBlade = null;
	const bead = (c, sprite) => {
		if (!curBlade || state !== 'wiping') return;
		const { a, b, ang } = curBlade;
		const ox = Math.cos(ang) * 5, oy = Math.sin(ang) * 5;
		const n = 26;
		for (let i = 0; i <= n; i++) {
			const t = i / n;
			const x = (lerp(a[0], b[0], t) + ox) * S, y = (lerp(a[1], b[1], t) + oy) * S;
			const r = (2.2 + Math.sin(i * 1.7 + uniforms.uTime.value * 9) * 0.8) * rain.k;
			c.drawImage(sprite, x - r, y - r, r * 2, r * 2);
		}
	};

	resize();
	new ResizeObserver(() => resize()).observe(root);

	let visible = true;
	new IntersectionObserver(([en]) => { visible = en.isIntersecting; }, { threshold: 0 }).observe(root);

	// Begin the wipe once the preloader has gone (or straight away).
	if (hero) {
		const go = () => setTimeout(startWipe, 900);
		const html = document.documentElement;
		if (html.classList.contains('is-loaded')) go();
		else {
			const mo = new MutationObserver(() => { if (html.classList.contains('is-loaded')) { mo.disconnect(); go(); } });
			mo.observe(html, { attributes: true, attributeFilter: ['class'] });
			setTimeout(() => { if (state === 'dirty') { mo.disconnect(); startWipe(); } }, 6000);
		}
	}

	root.classList.add('is-webgl');
	let last = performance.now();
	let scrollY = 0;
	addEventListener('scroll', () => { scrollY = window.scrollY; }, { passive: true });

	function frame(now) {
		requestAnimationFrame(frame);
		const dt = Math.min(0.05, (now - last) / 1000);
		last = now;
		if (!visible || document.hidden) return;
		uniforms.uTime.value += dt;
		// Subtle parallax on scroll.
		uniforms.uPar.value.set(0, clamp(scrollY / Math.max(1, H), 0, 1) * -0.03);

		if (state === 'wiping') {
			wipeT += dt / WIPE;
			const steps = 5;
			for (let s = 1; s <= steps; s++) {
				const t = easeInOut(clamp(wipeT - (dt / WIPE) * (1 - s / steps), 0, 1));
				const b = bladeAt(t);
				if (prev) paintSweep(prev, b);
				prev = b;
			}
			curBlade = prev;
			maskT.needsUpdate = true;
			// Place the 3D squeegee.
			const p = prev;
			sq.position.set(p.x - W / 2, H / 2 - p.y, 0);
			sq.rotation.set(0, 0, -p.ang);
			sq.scale.setScalar(L);
			const asp = W / H;
			uniforms.uB0.value.set((p.a[0] / W) * asp, 1 - p.a[1] / H);
			uniforms.uB1.value.set((p.b[0] / W) * asp, 1 - p.b[1] / H);
			uniforms.uBladeOn.value = clamp(wipeT * 8, 0, 1) * clamp((1 - wipeT) * 8, 0, 1);
			if (wipeT >= 1) finish();
		}
		if (state === 'done') {
			doneT += dt;
			if (glintT > 0) glintT += dt * 1.1;
			uniforms.uGlint.value = glintT > 0 && glintT < 2.6 ? glintT - 0.3 : 0;
		}
		// Wet sheen evaporates.
		wctx.fillStyle = 'rgba(0,0,0,0.018)';
		wctx.fillRect(0, 0, wetC.width, wetC.height);
		wetT.needsUpdate = true;

		rain.update(dt, streak);
		rain.render(bead);
		waterT.needsUpdate = true;
		if (state === 'dirty') maskT.needsUpdate = true;

		renderer.clear();
		renderer.render(quadScene, quadCam);
		if (sq && sq.visible) {
			renderer.clearDepth();
			renderer.render(sqScene, sqCam);
		}
	}
	requestAnimationFrame(frame);
}

function boot() {
	const roots = document.querySelectorAll('[data-sl-glass]');
	if (!roots.length) return;
	if (reduced || !webglOK()) {
		roots.forEach((r) => r.classList.add('is-static', 'is-clean'));
		document.documentElement.classList.add('sl-hero-clean');
		return;
	}
	roots.forEach((r) => initGlass(r).catch((e) => {
		r.classList.add('is-static', 'is-clean');
		document.documentElement.classList.add('sl-hero-clean');
		console.warn('[sheerline] glass fallback', e);
	}));
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
