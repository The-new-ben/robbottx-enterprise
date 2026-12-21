/* RobbottX 3D viewer: Elin's head as a product model. Loaded only when the visitor asks for it.
   Every object in the model carries its tree line (tree_id, part, part number, truth label, size, source),
   so a click on a part shows the same record as the parts list on the page. */
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const GROUPS = { A: 'Structure and shells', B: 'Skin, hair and neck cover', C: 'Face motors', D: 'Eyes', E: 'Eyelids', F: 'Jaw', G: 'Neck', H: 'Voice and hearing', J: 'Motion and heat sensors', K: 'Electronics', L: 'Cables', M: 'Fasteners' };
const TRUTH = [['manufacturer spec', 'Manufacturer spec', 'is-maker', '#0B7A6E'], ['maker', 'Manufacturer spec', 'is-maker', '#0B7A6E'], ['our design', 'Our design', 'is-design', '#4A5257'],
  ['design', 'Our design', 'is-design', '#4A5257'], ['placeholder', 'Size to verify', 'is-verify', '#B26B00'], ['verify', 'Size to verify', 'is-verify', '#B26B00'],
  ['illustration', 'Illustration', 'is-illustration', '#AEB5B9']];
const truthOf = (t) => TRUTH.find(([k]) => String(t || '').startsWith(k)) || ['', 'Size to verify', 'is-verify', '#D29A3C'];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const clean = (s) => String(s || '').split(';').map((x) => x.replace(/\s*\((?:new tree line, )?(?:round \d+|[A-M]\d+)\)/gi, '').trim())
  .filter((x) => x && !/round[- ]\d|meshy/i.test(x) && !/^[A-M]\d+$/.test(x)).join('; ');
// Names written into the model file before a line was corrected (S01.F4 is not ISO 7379, fixed 21 Dec 2026). Drop after the next model rebuild.
const RENAMED = [[/shoulder screw ISO 7379 d4/i, 'shoulder screw, 4 mm shoulder']];
const base = (p) => RENAMED.reduce((s, [re, to]) => s.replace(re, to), clean(String(p || '').replace(/ #\d+ of \d+.*$/, '').replace(/ #\d+$/, '')));
const groupOf = (tid) => GROUPS[(tid || '').split('.')[1]?.[0]] || '';
const lineAnchor = (tid) => '/robots/elin/head/#' + String(tid || '').toLowerCase().replace(/\./g, '-');

const P = (o) => new THREE.MeshPhysicalMaterial(o);
const LIB = {
  'servo-xl': { color: 0x1c1e20, roughness: 0.42, clearcoat: 0.2, clearcoatRoughness: 0.5 }, 'servo-xm-mid': { color: 0x3a3e42, metalness: 1, roughness: 0.34, anisotropy: 0.5 },
  'servo-xm-cap': { color: 0x1a1c1e, roughness: 0.45 }, 'horn-alu': { color: 0xc7cbce, metalness: 1, roughness: 0.26, anisotropy: 0.6 }, 'horn-plastic': { color: 0x2a2c2e, roughness: 0.5 },
  'label': { color: 0xc9cdd0, roughness: 0.6 }, 'hole': { color: 0x050506, roughness: 0.9 }, 'connector-white': { color: 0xe9e5da, roughness: 0.55 }, 'connector-black': { color: 0x161718, roughness: 0.55 },
  'pin-tin': { color: 0xb8bcbf, metalness: 1, roughness: 0.3 }, 'pin-gold': { color: 0xd4af6a, metalness: 1, roughness: 0.22 }, 'steel-bearing': { color: 0xd6d9db, metalness: 1, roughness: 0.12 },
  'seal-rubber': { color: 0x17181a, roughness: 0.62 }, 'seal-orange': { color: 0xc4612a, roughness: 0.6 }, 'screw-blackoxide': { color: 0x1e2022, metalness: 1, roughness: 0.34, clearcoat: 0.3 },
  'steel-zinc': { color: 0xb4b9bd, metalness: 1, roughness: 0.3 }, 'steel-stainless': { color: 0xc5c9cc, metalness: 1, roughness: 0.2, anisotropy: 0.4 }, 'brass': { color: 0xb08d57, metalness: 1, roughness: 0.3 },
  'pcb-mask': { color: 0x101315, roughness: 0.45, clearcoat: 0.8, clearcoatRoughness: 0.25 }, 'pcb-edge': { color: 0x8a7b4e, roughness: 0.6 }, 'pcb-silk': { color: 0xe8e8e4, roughness: 0.7 },
  'pad-enig': { color: 0xd9b36a, metalness: 1, roughness: 0.2 }, 'ic-mold': { color: 0x121314, roughness: 0.5 }, 'ic-mark': { color: 0x8e9295, roughness: 0.7 },
  'cap-can': { color: 0xc9cdd0, metalness: 1, roughness: 0.3 }, 'cap-sleeve': { color: 0x1d2b3a, roughness: 0.4, clearcoat: 0.5 }, 'cap-base': { color: 0x202020, roughness: 0.7 },
  'alu-bead': { color: 0xb7bbbe, metalness: 1, roughness: 0.4, anisotropy: 0.25 }, 'alu-anod-graphite': { color: 0x2b2f33, metalness: 1, roughness: 0.34, anisotropy: 0.3 },
  'pa12-print': { color: 0x383b3e, roughness: 0.82, sheen: 0.3, sheenRoughness: 0.9, sheenColor: 0x6a6f73 },
  'pa12-ghost': { color: 0x5a6066, roughness: 0.6, transparent: true, opacity: 0.28, depthWrite: false, side: THREE.DoubleSide },
  'ptfe': { color: 0xf1f1ee, roughness: 0.35 }, 'magnet-ni': { color: 0xa8abad, metalness: 1, roughness: 0.2 }, 'rubber': { color: 0x2e2f30, roughness: 0.85 },
  'wire-black': { color: 0x1c1d1f, roughness: 0.45, clearcoat: 0.4 }, 'wire-red': { color: 0xa3231c, roughness: 0.45, clearcoat: 0.4 }, 'wire-white': { color: 0xd9d9d4, roughness: 0.5 },
  'ffc': { color: 0xc79a3f, metalness: 0.2, roughness: 0.45 }, 'mesh-poly': { color: 0xcfcbc2, roughness: 0.85 }, 'spring': { color: 0x8e9296, metalness: 1, roughness: 0.3 },
  'teeth': { color: 0xede8dd, roughness: 0.2, clearcoat: 0.6 }, 'gum': { color: 0xc77e7a, roughness: 0.35, clearcoat: 0.5 }, 'petg': { color: 0xd7b9a6, roughness: 0.35 },
  'eye-sclera': { color: 0xeeede8, roughness: 0.25, clearcoat: 0.9, clearcoatRoughness: 0.05 }, 'eye-iris': { color: 0x6e7f6a, roughness: 0.45 }, 'eye-pupil': { color: 0x060606, roughness: 0.3 },
  'eye-cornea': { color: 0xffffff, roughness: 0.0, transmission: 1, ior: 1.376, thickness: 0.0006, clearcoat: 1, clearcoatRoughness: 0 },
  'lens-glass': { color: 0x0a0c10, roughness: 0.04, clearcoat: 1 }, 'speaker-cone': { color: 0x2a2c2e, roughness: 0.75 }, 'sleeve-ptfe': { color: 0xe8e8e4, roughness: 0.4 }, 'fuse-ceramic': { color: 0xd9d3c3, roughness: 0.5 },
  'knit-navy': { color: 0x525355, roughness: 0.9, sheen: 1, sheenRoughness: 0.55, sheenColor: 0x9aa4b4 },
};

export function mount(box) {
  const urls = { parts: box.dataset.parts, face: box.dataset.face, faceHq: box.dataset.faceHq };
  const recordTag = box.querySelector('script[data-rbtx-lines]');
  const LINES = recordTag ? JSON.parse(recordTag.textContent || '{}') : {};
  const line = (tid) => LINES[tid] || ['', '', '', '', ''];
  // A line confirmed on the maker's page after the model was built keeps that label here too, so the model agrees with the parts list.
  const truthNode = (u) => (line(u.tree_id)[4] === 'maker' ? 'maker' : u.truth);
  box.classList.add('is-live');
  box.insertAdjacentHTML('beforeend', `
  <div class="rbtx-3d-stage" aria-label="3D model of Elin's head: drag to turn, scroll to zoom, click a part">
    <canvas tabindex="0"></canvas><div class="rbtx-3d-tip"></div>
    <div class="rbtx-3d-load"><span data-t>Loading the model</span><i data-bar></i></div>
    <div class="rbtx-3d-tools">
      <div class="rbtx-3d-grp" role="group" aria-label="View"><button type="button" data-view="front">Front</button><button type="button" data-view="q34">3/4</button><button type="button" data-view="side">Side</button><button type="button" data-view="back">Back</button><button type="button" data-view="top">Top</button></div>
      <div class="rbtx-3d-grp"><label>Explode <input type="range" min="0" max="100" value="0" data-explode aria-label="Pull the parts apart"></label><label>Section <input type="range" min="0" max="100" value="0" data-clip aria-label="Cut through the skin and shells"></label></div>
      <div class="rbtx-3d-grp" role="group" aria-label="Layers">
        <label><input type="checkbox" data-layer="skin" checked>Skin</label><label><input type="checkbox" data-layer="hair" checked>Hair</label>
        <label><input type="checkbox" data-layer="shell" checked>Shells</label><label><input type="checkbox" data-layer="fast" checked>Screws</label>
        <button type="button" data-xray aria-pressed="false">X-ray</button><button type="button" data-truth aria-pressed="false">Truth colours</button><button type="button" data-hq hidden disabled>Full detail skin</button>
      </div>
    </div>
  </div>
  <div class="rbtx-3d-side">
    <div class="rbtx-3d-tabs" role="tablist"><button type="button" role="tab" aria-selected="true" data-tab="part">Selected part</button><button type="button" role="tab" aria-selected="false" data-tab="list">All parts</button></div>
    <div class="rbtx-3d-pane" data-pane="part"><p class="rbtx-small">Click a part in the model, or pick one from the list.</p></div>
    <div class="rbtx-3d-pane" data-pane="list" hidden><input type="search" placeholder="Motor, bearing, S01.K2, XM430" aria-label="Find a part" data-q><div class="rbtx-3d-list" data-list></div></div>
  </div>`);
  const $ = (s) => box.querySelector(s);
  if (urls.faceHq) {
    fetch(urls.faceHq, { method: 'HEAD' }).then((r) => { $('[data-hq]').hidden = !r.ok; }).catch(() => {});
  }
  const stage = $('.rbtx-3d-stage'), canvas = $('canvas');

  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
  renderer.setClearColor(0x000000, 0); renderer.setPixelRatio(Math.min(devicePixelRatio, 2)); renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.NeutralToneMapping; renderer.toneMappingExposure = 1.05; renderer.localClippingEnabled = true;
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  const scene = new THREE.Scene();
  const pm = new THREE.PMREMGenerator(renderer); scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture; scene.environmentIntensity = 0.9;
  const cam = new THREE.PerspectiveCamera(28, 1, 0.01, 20);
  const ctl = new OrbitControls(cam, canvas); ctl.enableDamping = true; ctl.minDistance = 0.22; ctl.maxDistance = 2.4; ctl.target.set(0, -0.035, 0);
  const key = new THREE.DirectionalLight(0xfff4ea, 2.2); key.position.set(0.7, 0.9, -0.8); key.castShadow = true;
  key.shadow.mapSize.set(2048, 2048); Object.assign(key.shadow.camera, { left: -0.3, right: 0.3, top: 0.3, bottom: -0.3, near: 0.1, far: 3 }); key.shadow.bias = -0.0004; key.shadow.radius = 4;
  const rim = new THREE.DirectionalLight(0xe8f0ff, 1.1); rim.position.set(-0.6, 0.6, 0.9);
  scene.add(key, rim, new THREE.HemisphereLight(0xf2f4f5, 0x9aa1a5, 0.35));
  const ground = new THREE.Mesh(new THREE.CircleGeometry(0.6, 96), new THREE.ShadowMaterial({ opacity: 0.18 })); ground.rotation.x = -Math.PI / 2; ground.position.y = -0.2116; ground.receiveShadow = true; scene.add(ground);
  const root = new THREE.Group(); scene.add(root);
  const VIEWS = { front: [0, -0.02, -0.98], q34: [0.62, 0.06, -0.8], side: [0.98, -0.02, 0], back: [-0.55, 0.25, 0.8], top: [0.02, 1.0, -0.28] };
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  function view(n, t = 600) {
    const to = new THREE.Vector3(...VIEWS[n]), from = cam.position.clone(), tgt0 = ctl.target.clone(), tgt1 = new THREE.Vector3(0, -0.035, 0), t0 = performance.now();
    const step = (now) => { const k = reduce ? 1 : Math.min(1, (now - t0) / t), e = k < 0.5 ? 2 * k * k : 1 - (-2 * k + 2) ** 2 / 2;
      cam.position.lerpVectors(from, to, e); ctl.target.lerpVectors(tgt0, tgt1, e); if (k < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
  }
  cam.position.set(...VIEWS.q34);

  const MATS = {};
  function physical(m) {
    const k = (m.name || '').replace(/^m\./, '').replace(/\.\d+$/, '');
    if (k === 'skin-elin' || k === 'hair-elin') {
      const skin = k === 'skin-elin';
      const n = P({ map: m.map, normalMap: m.normalMap, normalScale: new THREE.Vector2(0.9, 0.9), roughnessMap: m.roughnessMap, roughness: skin ? 0.62 : 0.55, metalness: 0,
        sheen: skin ? 0.35 : 0.8, sheenRoughness: skin ? 0.55 : 0.35, sheenColor: new THREE.Color(skin ? 0xffd6c4 : 0xc9a27e), clearcoat: skin ? 0.06 : 0, clearcoatRoughness: 0.45,
        specularIntensity: skin ? 0.55 : 0.7, anisotropy: skin ? 0 : 0.6, side: THREE.DoubleSide });
      n.name = m.name; return n;
    }
    if (k === 'knit-navy' && !MATS[k] && m.map) {
      MATS[k] = P({ color: 0xffffff, map: m.map, normalMap: m.normalMap, normalScale: new THREE.Vector2(1, 1), roughnessMap: m.roughnessMap,
        roughness: 1, metalness: 0, sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(0x707377) });
      MATS[k].name = m.name;
    }
    if (!MATS[k]) { const d = LIB[k]; MATS[k] = d ? P({ ...d }) : m; MATS[k].name = m.name; }
    return MATS[k];
  }
  const NODES = [];
  const layerOf = (t) => t === 'S01.B1' ? 'skin' : t === 'S01.B9' ? 'hair' : t === 'S01.B10' ? 'neck' : (t === 'S01.A2' || t === 'S01.A3') ? 'shell' : /^S01\.(M|A4|A5)/.test(t) ? 'fast' : 'mech';
  function adopt(gltf) {
    gltf.scene.traverse((o) => {
      if (o.isMesh) { o.material = physical(o.material); o.castShadow = true; o.receiveShadow = true; o.userData.mat0 = o.material; }
      if (o.userData && o.userData.tree_id && !NODES.includes(o)) { o.userData.base = o.position.clone(); o.userData.layer = layerOf(o.userData.tree_id); NODES.push(o); }
    });
    root.add(gltf.scene);
  }
  const loader = new GLTFLoader(); const prog = {};
  function load(url, label) {
    prog[url] = [0, 0];
    return new Promise((res, rej) => loader.load(url, (g) => { adopt(g); res(g); }, (e) => { prog[url] = [e.loaded, e.total || 0]; showProg(label); }, rej));
  }
  function showProg(label) {
    let a = 0, b = 0; for (const [l, t] of Object.values(prog)) { a += l; b += t; }
    $('[data-t]').textContent = `${label}: ${(a / 1048576).toFixed(1)} MB${b ? ` of ${(b / 1048576).toFixed(1)}` : ''}`;
    if (b) $('[data-bar]').style.width = (100 * a / b).toFixed(1) + '%';
  }
  let faceScene = null;
  const isIn = (o, s) => { while (o) { if (o === s) return true; o = o.parent; } return false; };
  async function loadFace(url) {
    const g = await load(url, 'Skin and hair');
    if (faceScene) { root.remove(faceScene); for (let i = NODES.length - 1; i >= 0; i--) if (isIn(NODES[i], faceScene) || !NODES[i].parent) NODES.splice(i, 1); }
    faceScene = g.scene; applyAll(); buildList();
  }

  const S = { explode: 0, clip: 0, xray: false, truth: false, layers: { skin: true, hair: true, neck: true, shell: true, fast: true, mech: true }, sel: null };
  const plane = new THREE.Plane(new THREE.Vector3(-1, 0, 0), 1);
  function applyAll() {
    plane.constant = 0.11 - 0.22 * S.clip;
    for (const o of NODES) {
      const L = o.userData.layer, cover = L === 'skin' || L === 'hair' || L === 'neck' || L === 'shell';
      o.visible = S.layers[L] !== false;
      const e = o.userData.explode; if (e) o.position.copy(o.userData.base).add(new THREE.Vector3(e[0], e[1], e[2]).multiplyScalar(S.explode));
      o.traverse((m) => {
        if (!m.isMesh) return;
        let mat = m.userData.mat0;
        if (S.truth) mat = truthMat(truthNode(o.userData));
        if (S.sel && S.sel === o) mat = selMat(mat);
        if (cover && (S.clip > 0 || S.xray)) mat = coverMat(mat, L);
        m.material = mat;
      });
    }
  }
  const TM = {}; const truthMat = (t) => { const [k, , , hex] = truthOf(t); return TM[k] ||= P({ color: hex, roughness: 0.55, metalness: 0.1, side: THREE.DoubleSide }); };
  const SM = new WeakMap(); const selMat = (m) => { if (!SM.has(m)) { const c = m.clone(); c.emissive = new THREE.Color(0x0b7a6e); c.emissiveIntensity = 0.55; SM.set(m, c); } return SM.get(m); };
  const CM = new WeakMap(); const coverMat = (m, L) => {
    const k = S.xray ? 'x' : 'c'; let map = CM.get(m); if (!map) CM.set(m, map = {});
    if (!map[k]) { const c = m.clone(); c.clippingPlanes = [plane]; c.side = THREE.DoubleSide; if (S.xray) { c.transparent = true; c.opacity = L === 'shell' ? 0.1 : 0.16; c.depthWrite = false; } map[k] = c; }
    return map[k];
  };

  const ray = new THREE.Raycaster(), ptr = new THREE.Vector2(); let down = null;
  const visibleUp = (o) => { while (o) { if (!o.visible) return false; o = o.parent; } return true; };
  const owner = (o) => { while (o && !(o.userData && o.userData.tree_id)) o = o.parent; return o; };
  function pick(ev) {
    const r = canvas.getBoundingClientRect(); ptr.set(((ev.clientX - r.left) / r.width) * 2 - 1, -((ev.clientY - r.top) / r.height) * 2 + 1);
    ray.setFromCamera(ptr, cam);
    const hits = ray.intersectObject(root, true).filter((h) => {
      if (!h.object.visible || !visibleUp(h.object)) return false;
      const n = owner(h.object); if (!n) return false;
      const L = n.userData.layer;
      return !((L === 'skin' || L === 'hair' || L === 'neck' || L === 'shell') && (S.xray || (S.clip > 0 && plane.distanceToPoint(h.point) < 0)));
    });
    return hits.length ? owner(hits[0].object) : null;
  }
  canvas.addEventListener('pointerdown', (e) => { down = [e.clientX, e.clientY]; });
  canvas.addEventListener('pointerup', (e) => { if (down && Math.hypot(e.clientX - down[0], e.clientY - down[1]) < 5) select(pick(e)); down = null; });
  const tip = $('.rbtx-3d-tip'); let hoverT = 0;
  canvas.addEventListener('pointermove', (e) => {
    if (e.pointerType !== 'mouse' || e.buttons) { tip.style.display = 'none'; return; }
    const now = performance.now(); if (now - hoverT < 60) return; hoverT = now;
    const n = pick(e); if (!n) { tip.style.display = 'none'; return; }
    const r = stage.getBoundingClientRect(); tip.textContent = `${n.userData.tree_id} · ${base(n.userData.part)}`;
    tip.style.display = 'block'; tip.style.left = (e.clientX - r.left + 14) + 'px'; tip.style.top = (e.clientY - r.top + 14) + 'px';
  });
  canvas.addEventListener('pointerleave', () => { tip.style.display = 'none'; });

  const count = (n) => { const b = base(n.userData.part), t = n.userData.tree_id; return NODES.filter((o) => o.userData.tree_id === t && base(o.userData.part) === b).length; };
  function select(n, focus) {
    S.sel = n; applyAll(); tab('part');
    const pane = $('[data-pane="part"]');
    if (!n) { pane.innerHTML = '<p class="rbtx-small">Click a part in the model, or pick one from the list.</p>'; return; }
    const u = n.userData, [, label, cls] = truthOf(truthNode(u)), k = count(n), [lname, lpn, lsrc, page] = line(u.tree_id);
    const mass = u.mass_g != null && +u.mass_g > 0 ? `${(+u.mass_g).toFixed(u.mass_g < 1 ? 2 : 1)} g` : '';
    pane.innerHTML = `<p class="rbtx-eyebrow">${esc(groupOf(u.tree_id))} · ${esc(u.tree_id)}</p><h3>${esc(base(u.part))}</h3>
      <p class="rbtx-chips"><span class="rbtx-chip ${cls}">${esc(label)}</span></p>
      <dl><dt>Tree line</dt><dd>${esc(lname)}</dd><dt>Part number</dt><dd class="rbtx-mono">${page ? `<a href="${esc(page)}">${esc(lpn)}</a>` : esc(lpn)}</dd>
      <dt>Size, mm</dt><dd class="rbtx-mono">${esc(clean(u.dims_mm).split(';')[0])}</dd><dt>In the head</dt><dd class="rbtx-mono">${k}</dd>
      <dt>Mass, each</dt><dd class="rbtx-mono">${esc(mass)}</dd><dt>Source</dt><dd>${esc(lsrc || clean(u.source))}</dd></dl>
      <p class="rbtx-actions"><button type="button" class="rbtx-btn" data-iso>Only this part</button><button type="button" class="rbtx-btn" data-all>Show all</button><a class="rbtx-btn" href="${esc(lineAnchor(u.tree_id))}">Its line</a></p>`;
    pane.querySelector('[data-iso]').onclick = () => { for (const o of NODES) o.visible = o === n || (o.userData.tree_id === u.tree_id && base(o.userData.part) === base(u.part)); };
    pane.querySelector('[data-all]').onclick = () => applyAll();
    if (focus) frame(n);
  }
  function frame(n) {
    const b = new THREE.Box3().setFromObject(n), c = b.getCenter(new THREE.Vector3()), s = Math.max(0.06, b.getSize(new THREE.Vector3()).length() * 2.6);
    const dir = cam.position.clone().sub(ctl.target).normalize(), from = cam.position.clone(), t0 = ctl.target.clone(), to = c.clone().add(dir.multiplyScalar(s)), st = performance.now();
    const step = (now) => { const k = reduce ? 1 : Math.min(1, (now - st) / 500); cam.position.lerpVectors(from, to, k); ctl.target.lerpVectors(t0, c, k); if (k < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
  }
  function buildList() {
    const groups = {};
    for (const o of NODES) { const u = o.userData, key = u.tree_id + '|' + base(u.part); (groups[key] ||= { n: o, k: 0 }).k++; }
    const rows = Object.values(groups).sort((a, b) => a.n.userData.tree_id.localeCompare(b.n.userData.tree_id, 'en', { numeric: true }));
    const q = $('[data-q]').value.trim().toLowerCase(); let last = '', html = '';
    for (const r of rows) {
      const u = r.n.userData, hay = `${u.tree_id} ${base(u.part)} ${line(u.tree_id)[1]} ${line(u.tree_id)[0]} ${groupOf(u.tree_id)}`.toLowerCase();
      if (q && !hay.includes(q)) continue;
      const g = groupOf(u.tree_id); if (g !== last) { html += `<h4>${esc(g)}</h4>`; last = g; }
      html += `<button type="button" data-id="${NODES.indexOf(r.n)}"><span>${esc(base(u.part))}</span><small>${esc(u.tree_id)} ×${r.k}</small></button>`;
    }
    $('[data-list]').innerHTML = html || '<p class="rbtx-small">No part matches.</p>';
  }
  $('[data-list]').addEventListener('click', (e) => { const b = e.target.closest('button[data-id]'); if (b) select(NODES[+b.dataset.id], true); });
  $('[data-q]').addEventListener('input', buildList);
  function tab(n) { box.querySelectorAll('.rbtx-3d-tabs button').forEach((b) => b.setAttribute('aria-selected', b.dataset.tab === n)); box.querySelectorAll('.rbtx-3d-pane').forEach((p) => { p.hidden = p.dataset.pane !== n; }); }
  $('.rbtx-3d-tabs').addEventListener('click', (e) => { const b = e.target.closest('button'); if (b) tab(b.dataset.tab); });
  box.querySelectorAll('[data-view]').forEach((b) => { b.onclick = () => view(b.dataset.view); });
  $('[data-explode]').oninput = (e) => { S.explode = e.target.value / 100; applyAll(); };
  $('[data-clip]').oninput = (e) => { S.clip = e.target.value / 100; applyAll(); };
  box.querySelectorAll('[data-layer]').forEach((c) => { c.onchange = () => { S.layers[c.dataset.layer] = c.checked; if (c.dataset.layer === 'skin') S.layers.neck = c.checked; applyAll(); }; });
  $('[data-xray]').onclick = (e) => { S.xray = !S.xray; e.currentTarget.setAttribute('aria-pressed', S.xray); applyAll(); };
  $('[data-truth]').onclick = (e) => { S.truth = !S.truth; e.currentTarget.setAttribute('aria-pressed', S.truth); applyAll(); };
  $('[data-hq]').onclick = async (e) => {
    const b = e.currentTarget; b.disabled = true; $('.rbtx-3d-load').style.display = 'block';
    try { await loadFace(urls.faceHq); b.textContent = 'Full detail skin on'; } catch (err) { b.disabled = false; b.textContent = 'Full detail skin: try again'; }
    $('.rbtx-3d-load').style.display = 'none';
  };
  canvas.addEventListener('keydown', (e) => { if (e.key === 'Escape') select(null); });

  function size() { const r = stage.getBoundingClientRect(); renderer.setSize(r.width, r.height, false); cam.aspect = r.width / Math.max(1, r.height); cam.updateProjectionMatrix(); }
  new ResizeObserver(size).observe(stage); size();
  let spin = !reduce; ctl.addEventListener('start', () => { spin = false; });
  const TABLE_Y = -0.2116 + 0.015;
  renderer.setAnimationLoop(() => {
    if (spin) { const p = cam.position.clone().sub(ctl.target); p.applyAxisAngle(new THREE.Vector3(0, 1, 0), 0.0016); cam.position.copy(ctl.target).add(p); }
    const dist = cam.position.distanceTo(ctl.target); ctl.maxPolarAngle = Math.acos(Math.max(-1, Math.min(1, (TABLE_Y - ctl.target.y) / dist)));
    ctl.update(); renderer.render(scene, cam);
  });

  (async () => {
    try {
      await Promise.all([load(urls.parts, 'Parts'), loadFace(urls.face)]);
      $('.rbtx-3d-load').style.display = 'none'; applyAll(); buildList();
      $('[data-hq]').disabled = false;
      box.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
    } catch (err) {
      $('[data-t]').innerHTML = '<span class="rbtx-3d-err">The 3D model could not load. Reload the page and try again.</span>';
    }
  })();
}
