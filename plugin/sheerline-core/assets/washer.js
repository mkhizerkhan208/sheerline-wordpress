/**
 * Sheerline — the pressure washer.
 *
 * A pinned, scroll-driven Three.js scene looking down at a real photographed surface (deck, concrete
 * or stone). The "before" state is built in the shader from the same photo plus photographed lichen
 * and stain textures (algae patches, black streaks, grime in the grain). A stainless lance with a brass
 * nozzle and a green 25° tip sweeps the surface in overlapping lanes; its flat fan jet is a translucent
 * sheet plus thousands of GPU droplets, splash-back and drifting mist. A mask canvas, redrawn from the
 * scroll position every frame, records exactly where the fan has passed (R = clean, G = still wet), so
 * scrolling back un-washes it and the freshly cleaned path is dark, glossy and slowly dries.
 *
 * No WebGL / prefers-reduced-motion → a before/after drag slider.
 */
import * as THREE from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;

function webglOK() {
	try {
		const c = document.createElement('canvas');
		return !!(window.WebGL2RenderingContext && c.getContext('webgl2'));
	} catch (e) {
		return false;
	}
}

const texCache = new Map();
function loadTex(url, repeat) {
	if (texCache.has(url)) return texCache.get(url);
	const p = new Promise((res) => {
		new THREE.TextureLoader().load(
			url,
			(t) => {
				t.colorSpace = THREE.NoColorSpace;
				t.wrapS = t.wrapT = repeat ? THREE.RepeatWrapping : THREE.ClampToEdgeWrapping;
				t.anisotropy = 8;
				res(t);
			},
			undefined,
			() => res(null)
		);
	});
	texCache.set(url, p);
	return p;
}

const NOISE = /* glsl */ `
	float hash(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
	float noise(vec2 p) {
		vec2 i = floor(p), f = fract(p);
		vec2 u = f * f * (3.0 - 2.0 * f);
		return mix(mix(hash(i), hash(i + vec2(1, 0)), u.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), u.x), u.y);
	}
	float fbm(vec2 p) { float v = 0.0, a = 0.5; for (int i = 0; i < 5; i++) { v += a * noise(p); p = p * 2.03 + 11.7; a *= 0.5; } return v; }
	float segDist(vec2 p, vec2 a, vec2 b) {
		vec2 pa = p - a, ba = b - a;
		float h = clamp(dot(pa, ba) / max(dot(ba, ba), 1e-6), 0.0, 1.0);
		return length(pa - ba * h);
	}
`;

/* ---------- Surface shader ---------- */
const SURF_V = /* glsl */ `
	varying vec2 vUv;
	varying vec3 vW;
	void main() {
		vUv = uv;
		vec4 w = modelMatrix * vec4(position, 1.0);
		vW = w.xyz;
		gl_Position = projectionMatrix * viewMatrix * w;
	}
`;
const SURF_F = /* glsl */ `
	precision highp float;
	uniform sampler2D uClean, uLichen, uStains, uGrime, uMask;
	uniform vec2 uImgSize;
	uniform float uAsp, uOn, uTime, uAlgae, uStain, uShadowOn;
	uniform vec3 uLight, uCam;
	uniform vec2 uHa, uHb, uSa, uSb;
	varying vec2 vUv;
	varying vec3 vW;
	${NOISE}
	vec2 cover(vec2 uv) {
		float ri = uImgSize.x / uImgSize.y;
		vec2 s = uAsp < ri ? vec2(uAsp / ri, 1.0) : vec2(1.0, ri / uAsp);
		return (uv - 0.5) * s + 0.5;
	}
	float lum(vec3 c) { return dot(c, vec3(0.299, 0.587, 0.114)); }
	void main() {
		vec2 tuv = cover(vUv);
		vec3 clean = texture2D(uClean, tuv).rgb;
		float L0 = lum(clean);
		vec2 p = vec2(vUv.x * uAsp, vUv.y);

		// ---- before: algae / lichen patches, black stains, grime packed into the grain ----
		vec3 lich = texture2D(uLichen, p * 0.55 + vec2(0.21, 0.13)).rgb;
		float st = texture2D(uStains, p * 0.42 + vec2(0.4, 0.1)).r;
		float gr = texture2D(uGrime, p * 0.8).r;
		float patchA = smoothstep(0.38, 0.78, fbm(p * 2.6 + 3.1)) * uAlgae;
		float patchS = smoothstep(0.55, 0.15, st) * uStain;
		vec3 dull = mix(clean, vec3(L0), 0.5) * vec3(0.66, 0.63, 0.53);
		vec3 algae = lich * vec3(0.5, 0.6, 0.38) * (0.55 + L0 * 0.7);
		vec3 dirty = mix(dull, algae, patchA * 0.78);
		dirty *= 1.0 - patchS * 0.42;
		dirty *= 0.82 + 0.18 * smoothstep(0.08, 0.45, L0);   // dirt sits in the dark grain and joints
		dirty *= 0.92 + gr * 0.1;
		dirty = mix(dirty, dirty * vec3(0.9, 0.95, 0.85), smoothstep(0.6, 0.9, fbm(p * 9.0)) * 0.5);

		// ---- mask: ragged, water-cut edge ----
		vec4 mk = texture2D(uMask, vUv);
		float edgeN = (noise(p * 70.0) - 0.5) * 0.45 + (fbm(p * 16.0) - 0.5) * 0.5;
		float m = smoothstep(0.38, 0.62, mk.r + edgeN * 0.55);
		float wet = clamp(mk.g, 0.0, 1.0) * smoothstep(0.2, 0.6, mk.r + edgeN * 0.3);
		vec3 col = mix(dirty, clean * 1.03, m);

		// ---- wet: darker, more saturated, glossy (bump from the photo itself) ----
		col = mix(col, col * col * 1.35, wet * 0.45);
		col *= 1.0 - wet * 0.18;
		float e = 1.5 / 1600.0;
		float hx = lum(texture2D(uClean, tuv + vec2(e, 0.0)).rgb) - lum(texture2D(uClean, tuv - vec2(e, 0.0)).rgb);
		float hy = lum(texture2D(uClean, tuv + vec2(0.0, e)).rgb) - lum(texture2D(uClean, tuv - vec2(0.0, e)).rgb);
		vec3 N = normalize(vec3(-hx * 6.0, 1.0, hy * 6.0));
		vec3 V = normalize(uCam - vW);
		vec3 Lr = normalize(uLight);
		vec3 Hh = normalize(V + Lr);
		float nh = max(dot(N, Hh), 0.0);
		col += (pow(nh, 140.0) * 1.6 + pow(nh, 18.0) * 0.06) * wet;
		col += pow(1.0 - max(dot(N, V), 0.0), 5.0) * wet * 0.35 * vec3(0.78, 0.84, 0.92);

		// ---- impact line: white water, foam, a thin standing sheet ----
		float d = segDist(p, uHa, uHb);
		float foam = exp(-d * d * 2600.0) * (0.55 + 0.45 * noise(p * 160.0 + vec2(uTime * 23.0, -uTime * 17.0)));
		float spray = exp(-d * d * 300.0) * (0.5 + 0.5 * noise(p * 50.0 + uTime * 6.0));
		col = mix(col, vec3(0.93, 0.95, 0.96), foam * 0.75 * uOn);
		col += spray * 0.06 * uOn;
		// soft shadow of lance + gun on the surface
		float sd = segDist(p, uSa, uSb);
		col *= 1.0 - exp(-sd * sd * 1800.0) * 0.28 * uShadowOn;

		gl_FragColor = vec4(col, 1.0);
	}
`;

/* ---------- Particles ---------- */
const PART_V = /* glsl */ `
	attribute vec4 aSeed;
	uniform vec3 uN, uHc, uF, uUp;
	uniform float uLen, uTime, uKind, uPx, uSize, uOn;
	varying float vA;
	${NOISE}
	void main() {
		vec3 pos;
		float a = 1.0, sz = uSize;
		if (uKind < 0.5) {
			// jet droplets: nozzle → fan line
			float t = fract(uTime * (2.4 + aSeed.w * 0.8) + aSeed.y);
			float s = aSeed.x - 0.5;
			vec3 target = uHc + uF * s * uLen * (1.0 + (aSeed.z - 0.5) * 0.08);
			pos = mix(uN, target, t);
			vec3 side = normalize(cross(uF, target - uN));
			pos += side * (noise(vec2(aSeed.z * 40.0, uTime * 9.0)) - 0.5) * t * 0.09;
			pos += uF * (noise(vec2(aSeed.y * 30.0, uTime * 7.0)) - 0.5) * t * 0.05;
			a = smoothstep(0.0, 0.08, t) * (0.6 + 0.4 * (1.0 - t)) * (0.55 + aSeed.z * 0.45);
			sz *= 0.6 + t * 1.2;
		} else if (uKind < 1.5) {
			// splash-back: ballistic droplets thrown up from the impact line
			float life = 0.45 + aSeed.w * 0.5;
			float tau = fract(uTime / life + aSeed.y) * life;
			vec3 origin = uHc + uF * (aSeed.x - 0.5) * uLen;
			vec3 away = normalize(origin - uN);
			away.y = 0.0;
			away = normalize(away + vec3((aSeed.z - 0.5) * 1.6, 0.0, (aSeed.w - 0.5) * 1.6));
			vec3 vel = away * (0.9 + aSeed.z * 1.8) + vec3(0.0, 1.0 + aSeed.y * 1.9, 0.0);
			pos = origin + vel * tau + vec3(0.0, -4.9, 0.0) * tau * tau;
			pos.y = max(pos.y, 0.005);
			a = (1.0 - tau / life) * 0.9;
			sz *= 0.5 + aSeed.x * 0.9;
		} else {
			// mist: big soft puffs drifting up and toward the camera
			float life = 2.2 + aSeed.w * 1.6;
			float tau = fract(uTime / life + aSeed.y) * life;
			vec3 origin = uHc + uF * (aSeed.x - 0.5) * uLen * 1.3;
			pos = origin + vec3((aSeed.z - 0.5) * 0.7, 0.05, (aSeed.w - 0.5) * 0.5) + vec3((aSeed.z - 0.5) * 0.3, 0.22, 0.18) * tau;
			float k = tau / life;
			a = smoothstep(0.0, 0.2, k) * (1.0 - k) * (1.0 - k) * 0.075;
			sz *= 1.0 + k * 1.3;
		}
		vA = a * uOn;
		vec4 mv = viewMatrix * vec4(pos, 1.0);
		gl_Position = projectionMatrix * mv;
		gl_PointSize = min(sz * uPx / -mv.z, 220.0);
		if (uKind > 1.5) vA *= smoothstep(260.0, 140.0, sz * uPx / -mv.z);
	}
`;
const PART_F = /* glsl */ `
	precision highp float;
	uniform float uKind;
	uniform vec3 uColor;
	varying float vA;
	void main() {
		vec2 c = gl_PointCoord - 0.5;
		float d = length(c) * 2.0;
		if (d > 1.0) discard;
		float core = uKind < 1.5 ? smoothstep(1.0, 0.1, d) : smoothstep(1.0, 0.0, d) * smoothstep(1.0, 0.3, d);
		// droplets catch a highlight on one side
		float hl = uKind < 1.5 ? smoothstep(0.5, 0.0, length(c + vec2(0.15, 0.18))) * 0.6 : 0.0;
		gl_FragColor = vec4(uColor + hl, core * vA);
	}
`;

/* ---------- Fan sheet (continuous translucent water sheet) ---------- */
const SHEET_V = /* glsl */ `
	attribute vec2 aST;
	varying vec2 vST;
	void main() { vST = aST; gl_Position = projectionMatrix * viewMatrix * vec4(position, 1.0); }
`;
const SHEET_F = /* glsl */ `
	precision highp float;
	uniform float uTime, uOn;
	varying vec2 vST;
	${NOISE}
	void main() {
		float s = vST.x, t = vST.y;
		float streaks = noise(vec2(s * 60.0, t * 3.0 - uTime * 28.0)) * 0.6 + noise(vec2(s * 140.0, t * 6.0 - uTime * 40.0)) * 0.4;
		float edge = smoothstep(0.0, 0.12, s) * smoothstep(1.0, 0.88, s);
		float a = edge * (0.12 + streaks * 0.42) * (1.0 - t * 0.55) * smoothstep(0.0, 0.05, t);
		gl_FragColor = vec4(vec3(0.94, 0.97, 1.0), a * uOn);
	}
`;

function buildLance(env) {
	const g = new THREE.Group();
	const steel = new THREE.MeshStandardMaterial({ color: 0xdfe3e6, metalness: 1, roughness: 0.22, envMap: env });
	const brass = new THREE.MeshStandardMaterial({ color: 0xc9a25a, metalness: 1, roughness: 0.3, envMap: env });
	const tip = new THREE.MeshStandardMaterial({ color: 0x2f9a4a, metalness: 0.1, roughness: 0.45, envMap: env });
	const grip = new THREE.MeshStandardMaterial({ color: 0x15181b, metalness: 0.05, roughness: 0.7, envMap: env });
	const body = new THREE.MeshStandardMaterial({ color: 0x1f2a30, metalness: 0.3, roughness: 0.5, envMap: env });
	// Local frame: nozzle at origin, lance runs along +Y (back toward the operator).
	const add = (geo, mat, y) => { const m = new THREE.Mesh(geo, mat); m.position.y = y; g.add(m); return m; };
	add(new THREE.CylinderGeometry(0.028, 0.034, 0.07, 6), tip, 0.035);                 // QC tip (green = 25°)
	add(new THREE.CylinderGeometry(0.05, 0.05, 0.12, 6), brass, 0.13);                    // brass coupler (hex)
	add(new THREE.CylinderGeometry(0.035, 0.045, 0.06, 18), steel, 0.22);
	add(new THREE.CylinderGeometry(0.024, 0.024, 3.6, 16), steel, 2.05);                  // stainless lance
	add(new THREE.CylinderGeometry(0.05, 0.05, 0.9, 18), grip, 3.1);                      // foam grip
	add(new THREE.CylinderGeometry(0.07, 0.06, 0.5, 18), body, 4.1);                      // gun body
	return g;
}

async function initWasher(root, cfg) {
	const canvas = root.querySelector('.sl-wash__canvas');
	const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
	renderer.setPixelRatio(Math.min(1.75, devicePixelRatio || 1));
	renderer.outputColorSpace = THREE.SRGBColorSpace;
	renderer.toneMapping = THREE.ACESFilmicToneMapping;

	const scene = new THREE.Scene();
	const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 100);
	camera.position.set(0, 9.2, 6.0);
	camera.lookAt(0, 0, 0.3);
	const pmrem = new THREE.PMREMGenerator(renderer);
	const env = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
	scene.environment = env;
	const sun = new THREE.DirectionalLight(0xffffff, 2.2);
	sun.position.set(-4, 10, -3);
	scene.add(sun, new THREE.AmbientLight(0xffffff, 0.35));

	const [lichen, stains, grime] = await Promise.all([loadTex(cfg.tex.lichen, true), loadTex(cfg.tex.stains, true), loadTex(cfg.tex.grime, true)]);
	const surfaces = cfg.surfaces;
	let cur = surfaces[0];
	const first = await loadTex(cur.img, false);
	if (!first) throw new Error('surface texture');

	const maskC = document.createElement('canvas');
	const mctx = maskC.getContext('2d');
	const maskT = new THREE.CanvasTexture(maskC);
	maskT.colorSpace = THREE.NoColorSpace;
	maskT.generateMipmaps = false;
	maskT.minFilter = THREE.LinearFilter;

	const kinds = { deck: [1.0, 0.55], concrete: [0.45, 1.0], stone: [0.85, 0.7] };
	const su = {
		uClean: { value: first },
		uLichen: { value: lichen },
		uStains: { value: stains },
		uGrime: { value: grime },
		uMask: { value: maskT },
		uImgSize: { value: new THREE.Vector2(first.image.width, first.image.height) },
		uAsp: { value: 1.5 },
		uOn: { value: 0 },
		uTime: { value: 0 },
		uAlgae: { value: kinds.deck[0] },
		uStain: { value: kinds.deck[1] },
		uShadowOn: { value: 1 },
		uLight: { value: sun.position.clone().normalize() },
		uCam: { value: camera.position.clone() },
		uHa: { value: new THREE.Vector2() },
		uHb: { value: new THREE.Vector2() },
		uSa: { value: new THREE.Vector2() },
		uSb: { value: new THREE.Vector2() },
	};
	const plane = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.ShaderMaterial({ vertexShader: SURF_V, fragmentShader: SURF_F, uniforms: su, toneMapped: false }));
	plane.rotation.x = -Math.PI / 2;
	scene.add(plane);

	const lance = buildLance(env);
	scene.add(lance);

	// Particles
	const small = Math.min(innerWidth, innerHeight) < 700;
	const makePoints = (count, kind, size, color, blending) => {
		const geo = new THREE.BufferGeometry();
		const seed = new Float32Array(count * 4);
		for (let i = 0; i < seed.length; i++) seed[i] = Math.random();
		geo.setAttribute('position', new THREE.BufferAttribute(new Float32Array(count * 3), 3));
		geo.setAttribute('aSeed', new THREE.BufferAttribute(seed, 4));
		const mat = new THREE.ShaderMaterial({
			vertexShader: PART_V,
			fragmentShader: PART_F,
			transparent: true,
			depthWrite: false,
			blending,
			uniforms: {
				uN: { value: new THREE.Vector3() }, uHc: { value: new THREE.Vector3() }, uF: { value: new THREE.Vector3(1, 0, 0) }, uUp: { value: new THREE.Vector3(0, 1, 0) },
				uLen: { value: 1 }, uTime: { value: 0 }, uKind: { value: kind }, uPx: { value: 1 }, uSize: { value: size }, uOn: { value: 0 },
				uColor: { value: new THREE.Color(color) },
			},
		});
		const pts = new THREE.Points(geo, mat);
		pts.frustumCulled = false;
		scene.add(pts);
		return mat;
	};
	const jet = makePoints(small ? 2600 : 6500, 0, 0.032, 0xeef6fb, THREE.NormalBlending);
	const splash = makePoints(small ? 900 : 2200, 1, 0.026, 0xf4f8fb, THREE.NormalBlending);
	const mist = makePoints(small ? 160 : 320, 2, 0.34, 0xf2f5f7, THREE.NormalBlending);
	const pmats = [jet, splash, mist];

	// Fan sheet: triangle strip from nozzle (narrow) to the fan line (wide).
	const SEG = 24;
	const sheetGeo = new THREE.BufferGeometry();
	const sp = new Float32Array((SEG + 1) * 2 * 3);
	const st = new Float32Array((SEG + 1) * 2 * 2);
	const idx = [];
	for (let i = 0; i <= SEG; i++) {
		st.set([i / SEG, 0, i / SEG, 1], i * 4);
		if (i < SEG) { const a = i * 2; idx.push(a, a + 1, a + 2, a + 1, a + 3, a + 2); }
	}
	sheetGeo.setAttribute('position', new THREE.BufferAttribute(sp, 3));
	sheetGeo.setAttribute('aST', new THREE.BufferAttribute(st, 2));
	sheetGeo.setIndex(idx);
	const sheetMat = new THREE.ShaderMaterial({ vertexShader: SHEET_V, fragmentShader: SHEET_F, transparent: true, depthWrite: false, side: THREE.DoubleSide, uniforms: { uTime: { value: 0 }, uOn: { value: 0 } } });
	const sheet = new THREE.Mesh(sheetGeo, sheetMat);
	sheet.frustumCulled = false;
	scene.add(sheet);

	// ---- layout: fit the plane to exactly what the camera sees ----
	let W = 1, H = 1, bounds = { minX: -5, maxX: 5, minZ: -3, maxZ: 3 }, PW = 10, PD = 6;
	let path = null, fanUV = 0.2;
	const ray = new THREE.Raycaster();
	const ground = new THREE.Plane(new THREE.Vector3(0, 1, 0), 0);
	function resize() {
		const r = root.querySelector('.sl-wash__stage').getBoundingClientRect();
		W = Math.max(1, r.width);
		H = Math.max(1, r.height);
		renderer.setSize(W, H, false);
		camera.aspect = W / H;
		// Narrow screens: pull back so the surface still reads.
		camera.fov = W / H < 0.8 ? 52 : 34;
		camera.updateProjectionMatrix();
		camera.updateMatrixWorld(true);
		const pts = [[-1, -1], [1, -1], [-1, 1], [1, 1]].map(([x, y]) => {
			ray.setFromCamera(new THREE.Vector2(x, y), camera);
			const v = new THREE.Vector3();
			ray.ray.intersectPlane(ground, v);
			return v;
		});
		bounds = {
			minX: Math.min(...pts.map((p) => p.x)) - 0.3, maxX: Math.max(...pts.map((p) => p.x)) + 0.3,
			minZ: Math.min(...pts.map((p) => p.z)) - 0.3, maxZ: Math.max(...pts.map((p) => p.z)) + 0.3,
		};
		PW = bounds.maxX - bounds.minX;
		PD = bounds.maxZ - bounds.minZ;
		plane.scale.set(PW, PD, 1);
		plane.position.set((bounds.minX + bounds.maxX) / 2, 0, (bounds.minZ + bounds.maxZ) / 2);
		su.uAsp.value = PW / PD;
		maskC.width = 1024;
		maskC.height = Math.round(1024 / su.uAsp.value);
		for (const m of pmats) m.uniforms.uPx.value = H * renderer.getPixelRatio() / (2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)));
		buildLanes();
	}

	// Lanes in mask-canvas px (top = far side). Only the region the camera sees well is washed.
	function buildLanes() {
		const cw = maskC.width, ch = maskC.height;
		// Where on the plane is the visible "middle" of the screen? Keep lanes inside the inner 92%.
		const lanes = W / H < 0.8 ? 6 : 5;
		const top = ch * 0.1, bot = ch * 0.93;
		const gap = (bot - top) / (lanes - 1);
		const R = gap / 2;
		const xl = cw * 0.03, xr = cw * 0.97;
		const pts = [];
		for (let i = 0; i < lanes; i++) {
			const y = top + gap * i;
			const ltr = i % 2 === 0;
			const x0 = ltr ? xl : xr, x1 = ltr ? xr : xl;
			if (i === 0) pts.push([x0 - (ltr ? cw * 0.06 : -cw * 0.06), y]);
			for (let k = 0; k <= 30; k++) pts.push([lerp(x0, x1, k / 30), y]);
			if (i < lanes - 1) {
				const cx = x1, cy = y + R;
				for (let k = 1; k < 16; k++) {
					const a = -Math.PI / 2 + (k / 16) * Math.PI;
					pts.push([cx + (ltr ? 1 : -1) * Math.cos(a) * R * 0.9, cy + Math.sin(a) * R]);
				}
			} else {
				pts.push([x1 + (ltr ? cw * 0.06 : -cw * 0.06), y]);
			}
		}
		const len = [0];
		for (let i = 1; i < pts.length; i++) len.push(len[i - 1] + Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]));
		path = { pts, len, total: len[len.length - 1] };
		fanUV = gap * 1.3;
	}

	const pathAt = (t) => {
		const d = clamp(t, 0, 1) * path.total;
		let i = 1;
		while (i < path.len.length - 1 && path.len[i] < d) i++;
		const f = (d - path.len[i - 1]) / Math.max(1e-6, path.len[i] - path.len[i - 1]);
		const a = path.pts[i - 1], b = path.pts[i];
		return { x: lerp(a[0], b[0], f), y: lerp(a[1], b[1], f), dx: b[0] - a[0], dy: b[1] - a[1], i, d };
	};

	function strokeTo(t0, t1, style, width) {
		if (t1 <= t0) return;
		const a = pathAt(t0), b = pathAt(t1);
		mctx.strokeStyle = style;
		mctx.lineWidth = width;
		mctx.beginPath();
		mctx.moveTo(a.x, a.y);
		for (let i = a.i; i < b.i; i++) mctx.lineTo(path.pts[i][0], path.pts[i][1]);
		mctx.lineTo(b.x, b.y);
		mctx.stroke();
	}

	function drawMask(p) {
		mctx.globalCompositeOperation = 'source-over';
		mctx.fillStyle = '#000';
		mctx.fillRect(0, 0, maskC.width, maskC.height);
		mctx.lineCap = 'round';
		mctx.lineJoin = 'round';
		strokeTo(0, p, '#ff0000', fanUV);
		// Wetness: everything washed stays damp; the last stretch is soaking.
		mctx.globalCompositeOperation = 'lighter';
		strokeTo(0, p, 'rgba(0,70,0,1)', fanUV);
		const N = 14, span = 0.16;
		for (let k = 0; k < N; k++) {
			const t0 = Math.max(0, p - span * (k + 1) / N), t1 = Math.max(0, p - span * k / N);
			strokeTo(t0, t1, `rgba(0,${Math.round(185 * (1 - k / N))},0,1)`, fanUV * 1.02);
		}
		mctx.globalCompositeOperation = 'source-over';
		maskT.needsUpdate = true;
	}

	// canvas px → world (xz)
	const toWorld = (x, y) => new THREE.Vector3(bounds.minX + (x / maskC.width) * PW, 0, bounds.minZ + (y / maskC.height) * PD);
	const toP = (v) => new THREE.Vector2(((v.x - bounds.minX) / PW) * su.uAsp.value, 1 - (v.z - bounds.minZ) / PD);

	// ---- surfaces ----
	const chips = root.querySelectorAll('[data-surface]');
	const hud = (k) => root.querySelector(`[data-hud="${k}"]`);
	async function setSurface(key) {
		const s = surfaces.find((x) => x.key === key);
		if (!s) return;
		const t = await loadTex(s.img, false);
		if (!t) return;
		cur = s;
		su.uClean.value = t;
		su.uImgSize.value.set(t.image.width, t.image.height);
		const k = kinds[key] || kinds.deck;
		su.uAlgae.value = k[0];
		su.uStain.value = k[1];
		hud('psi').textContent = s.psi;
		hud('tip').textContent = s.tip;
		hud('note').textContent = s.note;
	}
	chips.forEach((c) => c.addEventListener('click', () => {
		chips.forEach((o) => { o.classList.toggle('is-on', o === c); o.setAttribute('aria-pressed', o === c ? 'true' : 'false'); });
		setSurface(c.dataset.surface);
	}));

	resize();
	new ResizeObserver(() => resize()).observe(root.querySelector('.sl-wash__stage'));
	let visible = false;
	new IntersectionObserver(([en]) => { visible = en.isIntersecting; }, { rootMargin: '200px 0px' }).observe(root);
	root.classList.add('is-webgl');

	let pS = 0, onS = 0, last = performance.now(), tm = 0;
	const tmpF = new THREE.Vector3();
	function frame(now) {
		requestAnimationFrame(frame);
		const dt = Math.min(0.05, (now - last) / 1000);
		last = now;
		if (!visible || document.hidden) return;
		tm += dt;
		const r = root.getBoundingClientRect();
		const span = Math.max(1, r.height - innerHeight);
		const pT = clamp(-r.top / span, 0, 1);
		// Washing runs from 6% to 94% of the pinned scroll.
		const target = clamp((pT - 0.06) / 0.88, 0, 1);
		pS = lerp(pS, target, Math.min(1, dt * 5));
		const on = target > 0.002 && target < 0.998 ? 1 : 0;
		onS = lerp(onS, on, Math.min(1, dt * 6));

		drawMask(pS);
		const P = pathAt(Math.max(0.0001, pS));
		const hc = toWorld(P.x, P.y);
		// Fan perpendicular to travel; a little hand tremor.
		const dir = new THREE.Vector3(P.dx, 0, P.dy).normalize();
		const fan = new THREE.Vector3(-dir.z, 0, dir.x);
		const fanLen = (fanUV / maskC.width) * PW * 0.95;
		hc.x += Math.sin(tm * 7.1) * 0.012;
		hc.z += Math.cos(tm * 5.3) * 0.012;
		const nozzle = hc.clone().add(new THREE.Vector3(0.45 + Math.sin(tm * 1.3) * 0.03, 1.35, 1.25));
		// Lance points from the nozzle back toward the operator (toward the camera, up and right).
		const back = new THREE.Vector3(0.38, 0.62, 1).normalize();
		lance.position.copy(nozzle);
		lance.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), back);

		for (const m of pmats) {
			m.uniforms.uN.value.copy(nozzle);
			m.uniforms.uHc.value.copy(hc);
			m.uniforms.uF.value.copy(fan);
			m.uniforms.uLen.value = fanLen;
			m.uniforms.uTime.value = tm;
			m.uniforms.uOn.value = onS;
		}
		// Sheet geometry.
		for (let i = 0; i <= SEG; i++) {
			const s = i / SEG - 0.5;
			tmpF.copy(fan).multiplyScalar(s * 0.03).add(nozzle);
			sp.set([tmpF.x, tmpF.y, tmpF.z], i * 6);
			tmpF.copy(fan).multiplyScalar(s * fanLen).add(hc);
			sp.set([tmpF.x, tmpF.y + 0.01, tmpF.z], i * 6 + 3);
		}
		sheetGeo.attributes.position.needsUpdate = true;
		sheetMat.uniforms.uTime.value = tm;
		sheetMat.uniforms.uOn.value = onS;

		const ha = hc.clone().addScaledVector(fan, -fanLen / 2), hb = hc.clone().addScaledVector(fan, fanLen / 2);
		su.uHa.value.copy(toP(ha));
		su.uHb.value.copy(toP(hb));
		// Shadow: the sun is high and behind; drop the lance onto the ground with a small offset.
		const sa = nozzle.clone().setY(0).add(new THREE.Vector3(0.25, 0, 0.4));
		const sb = nozzle.clone().addScaledVector(back, 4).setY(0).add(new THREE.Vector3(1.2, 0, 2.2));
		su.uSa.value.copy(toP(sa));
		su.uSb.value.copy(toP(sb));
		su.uOn.value = onS;
		su.uTime.value = tm;

		const pct = Math.round(pS * 100);
		hud('pct').textContent = String(pct);
		hud('bar').style.width = pct + '%';
		root.style.setProperty('--wash', pS.toFixed(3));

		renderer.render(scene, camera);
	}
	requestAnimationFrame(frame);
}

function staticMode(root, cfg) {
	root.classList.add('is-static');
	const imgs = root.querySelectorAll('.sl-wash__fallback img');
	root.querySelectorAll('[data-surface]').forEach((c) => c.addEventListener('click', () => {
		const s = cfg.surfaces.find((x) => x.key === c.dataset.surface);
		if (!s) return;
		root.querySelectorAll('[data-surface]').forEach((o) => { o.classList.toggle('is-on', o === c); o.setAttribute('aria-pressed', o === c ? 'true' : 'false'); });
		imgs.forEach((im) => { im.src = s.img; });
		const set = (k, v) => { const el = root.querySelector(`[data-hud="${k}"]`); if (el) el.textContent = v; };
		set('psi', s.psi); set('tip', s.tip); set('note', s.note);
	}));
}

function boot() {
	document.querySelectorAll('[data-sl-wash]').forEach((root) => {
		let cfg;
		try { cfg = JSON.parse(root.dataset.slWash); } catch (e) { return; }
		if (reduced || !webglOK()) { staticMode(root, cfg); return; }
		const start = () => initWasher(root, cfg).catch((e) => { console.warn('[sheerline] washer fallback', e); root.classList.remove('is-webgl'); staticMode(root, cfg); });
		// Build the scene (and fetch its textures) only when the section is getting close, so the first view loads fast.
		if (!('IntersectionObserver' in window)) { start(); return; }
		const io = new IntersectionObserver((en) => { if (en.some((x) => x.isIntersecting)) { io.disconnect(); start(); } }, { rootMargin: '600px 0px' });
		io.observe(root);
	});
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
else boot();
