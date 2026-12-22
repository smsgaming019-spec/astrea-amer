// The table stand as a real 3D model (Three.js): one sheet of glossy white
// acrylic bent into an L. Panel 10 x 14 cm, base 10 x 4.5 cm, 3 mm thick,
// leaning back 9 degrees. The logo is printed on the front of the panel only.
// Drag to turn it. Rendering runs only while something moves.
import { t } from './strings.js';
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

const W = 10, H = 14, D = 4.5, T = 0.3, LEAN = THREE.MathUtils.degToRad(9);
// Logo area: the whole panel face, edge to edge.
const LOGO_W = W, LOGO_H = H, LOGO_Y = H / 2;

function roundedTopPanel() {
  const r = 0.6, s = new THREE.Shape();
  s.moveTo(-W / 2, 0);
  s.lineTo(W / 2, 0);
  s.lineTo(W / 2, H - r);
  s.quadraticCurveTo(W / 2, H, W / 2 - r, H);
  s.lineTo(-W / 2 + r, H);
  s.quadraticCurveTo(-W / 2, H, -W / 2, H - r);
  s.closePath();
  return s;
}

function roundedFrontBase() {
  const r = 0.5, s = new THREE.Shape();
  s.moveTo(-W / 2, 0);
  s.lineTo(W / 2, 0);
  s.lineTo(W / 2, D - r);
  s.quadraticCurveTo(W / 2, D, W / 2 - r, D);
  s.lineTo(-W / 2 + r, D);
  s.quadraticCurveTo(-W / 2, D, -W / 2, D - r);
  s.closePath();
  return s;
}

// True when an image has about the panel's shape (within 12%).
export const nearPanel = (w, h) => Math.abs(w / h / (W / H) - 1) < 0.12;

// Draws the logo (or the empty "Your logo" frame) into a canvas texture.
function logoCanvas(img) {
  const c = document.createElement('canvas');
  c.width = 1024; c.height = Math.round(1024 * (LOGO_H / LOGO_W));
  const g = c.getContext('2d');
  if (img) {
    // A design made for the panel (about its shape) fills the face exactly;
    // any other logo is shown whole, as large as fits. Never cut a logo.
    const fill = nearPanel(img.width, img.height);
    const k = (fill ? Math.max : Math.min)(c.width / img.width, c.height / img.height);
    const w = img.width * k, h = img.height * k;
    const r = Math.round((0.6 / W) * c.width);
    g.save();
    g.beginPath(); g.roundRect(0, 0, c.width, c.height, [r, r, 0, 0]); g.clip();
    g.drawImage(img, (c.width - w) / 2, (c.height - h) / 2, w, h);
    g.restore();
  } else {
    g.strokeStyle = '#a3a5b8'; g.lineWidth = 6; g.setLineDash([26, 22]);
    const p = Math.round((0.6 / W) * c.width), r = 48;
    g.beginPath(); g.roundRect(p, p, c.width - p * 2, c.height - p * 2, r); g.stroke();
    g.fillStyle = '#77798c'; g.font = '500 56px "Plex Mono", ui-monospace, monospace';
    g.textAlign = 'center'; g.textBaseline = 'middle';
    g.fillText(t('logo.canvas'), c.width / 2, c.height / 2);
  }
  return c;
}

export function mountStand(host) {
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  } catch (e) {
    return null; // no WebGL: the CSS model stays
  }
  renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.domElement.className = 'st3d__canvas';
  renderer.domElement.setAttribute('aria-hidden', 'true');
  host.appendChild(renderer.domElement);

  const scene = new THREE.Scene();
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;

  const camera = new THREE.PerspectiveCamera(28, 1, 0.1, 200);
  // Seen from the front-right and a little above: the base reaches back, under the lean.
  camera.position.set(24, 15, 38);

  const acrylic = new THREE.MeshPhysicalMaterial({
    color: 0xeeeef7, roughness: 0.2, metalness: 0, clearcoat: 1, clearcoatRoughness: 0.06,
  });
  const extrude = { depth: T, bevelEnabled: true, bevelThickness: 0.03, bevelSize: 0.03, bevelSegments: 3, curveSegments: 16 };

  const stand = new THREE.Group();
  scene.add(stand);

  // Base: lies flat, reaching back (-z) from the foot of the panel, under
  // the panel's lean, so the front of the stand is the panel alone.
  const base = new THREE.Mesh(new THREE.ExtrudeGeometry(roundedFrontBase(), extrude), acrylic);
  base.rotation.x = -Math.PI / 2;
  base.position.y = 0;
  base.castShadow = true; base.receiveShadow = true;
  stand.add(base);

  // Panel: stands on the front edge of the base and leans back over it.
  const panel = new THREE.Group();
  panel.rotation.x = -LEAN;
  const sheet = new THREE.Mesh(new THREE.ExtrudeGeometry(roundedTopPanel(), extrude), acrylic);
  sheet.position.z = -T;
  sheet.castShadow = true; sheet.receiveShadow = true;
  panel.add(sheet);

  // Logo, printed on the front of the panel only (the back stays clear).
  const tex = new THREE.CanvasTexture(logoCanvas(null));
  tex.colorSpace = THREE.SRGBColorSpace;
  tex.anisotropy = renderer.capabilities.getMaxAnisotropy();
  // Printed ink keeps its exact colours: no tone mapping or lighting wash.
  const ink = new THREE.MeshBasicMaterial({ map: tex, transparent: true, toneMapped: false, polygonOffset: true, polygonOffsetFactor: -2 });
  const plane = new THREE.PlaneGeometry(LOGO_W, LOGO_H);
  const front = new THREE.Mesh(plane, ink);
  front.position.set(0, LOGO_Y, 0.034);
  panel.add(front);
  panel.position.y = T;
  stand.add(panel);

  // Counter and light
  const floor = new THREE.Mesh(new THREE.PlaneGeometry(80, 80), new THREE.ShadowMaterial({ opacity: 0.1 }));
  floor.rotation.x = -Math.PI / 2;
  floor.receiveShadow = true;
  scene.add(floor);
  const key = new THREE.DirectionalLight(0xffffff, 1.6);
  key.position.set(-6, 30, 18);
  key.castShadow = true;
  key.shadow.mapSize.set(2048, 2048);
  key.shadow.radius = 10;
  key.shadow.blurSamples = 20;
  Object.assign(key.shadow.camera, { left: -14, right: 14, top: 14, bottom: -14, near: 1, far: 60 });
  key.shadow.bias = -0.0004;
  scene.add(key, new THREE.AmbientLight(0xffffff, 0.35));

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.target.set(0, 6.4, 1.5);
  controls.enableZoom = false;
  controls.enablePan = false;
  controls.enableDamping = true;
  controls.dampingFactor = 0.08;
  controls.minPolarAngle = 0.55;
  controls.maxPolarAngle = 1.45;
  controls.update();

  /* render on demand: while dragging, while damping settles, on resize */
  let raf = 0, until = 0;
  const frame = () => {
    controls.update();
    renderer.render(scene, camera);
    raf = performance.now() < until ? requestAnimationFrame(frame) : 0;
  };
  const kick = (ms = 1200) => {
    until = Math.max(until, performance.now() + ms);
    if (!raf) raf = requestAnimationFrame(frame);
  };
  controls.addEventListener('start', () => kick(60000));
  controls.addEventListener('end', () => { until = performance.now() + 1200; });
  controls.addEventListener('change', () => kick());

  const size = () => {
    const w = host.clientWidth, h = host.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    kick(50);
  };
  new ResizeObserver(size).observe(host);
  size();
  host.classList.add('is-3d');

  return {
    setLogo(url) {
      const done = (img) => {
        tex.image = logoCanvas(img);
        tex.needsUpdate = true;
        kick(50);
      };
      if (!url) { done(null); return; }
      const img = new Image();
      img.onload = () => done(img);
      img.src = url;
    },
  };
}
