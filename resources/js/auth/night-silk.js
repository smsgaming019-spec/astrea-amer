// Sign-in screens: a sheet of black satin that folds slowly, with two soft
// gold lights running over its folds. One plane, shaped on the GPU. It sits
// fixed behind the form and never takes a click. It pauses when the tab is
// hidden, draws fewer pixels on slow devices, and shows one still frame when
// the visitor asks for reduced motion.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

export function canWebGL() {
  try {
    return !!(window.WebGL2RenderingContext && document.createElement('canvas').getContext('webgl2'));
  } catch { return false; }
}

export function initNightSilk(host) {
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const small = matchMedia('(max-width: 720px)').matches;
  const rtl = document.documentElement.dir === 'rtl';

  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ antialias: false, powerPreference: 'high-performance' });
  } catch { return; }
  // Satin is soft, so it can be drawn below screen resolution and scaled up.
  let scale = Math.min(window.devicePixelRatio || 1, 1.5) * 0.8;
  renderer.setPixelRatio(scale);
  renderer.setClearColor(0x161314, 1);
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  const canvas = renderer.domElement;
  canvas.setAttribute('aria-hidden', 'true');
  host.appendChild(canvas);

  const scene = new THREE.Scene();
  const pm = new THREE.PMREMGenerator(renderer);
  scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.06;
  pm.dispose();
  const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
  camera.position.set(0, 0, 14);

  const key = new THREE.DirectionalLight(0xfff1dc, 0.9);
  key.position.set(-6, 6, 8);
  scene.add(key);
  const gold = new THREE.PointLight(0xc39956, 70, 22, 1.6);
  const pale = new THREE.PointLight(0xe8c88a, 35, 20, 1.6);
  scene.add(gold, pale);

  const seg = small ? 120 : 200;
  const geo = new THREE.PlaneGeometry(36, 24, seg, Math.round(seg * 0.65));
  const mat = new THREE.MeshPhysicalMaterial({
    color: 0x0d0b0c, metalness: 0.3, roughness: 0.38, clearcoat: 1, clearcoatRoughness: 0.18,
    sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color(0xc39956),
  });
  const U = { uT: { value: 0 }, uM: { value: new THREE.Vector2(99, 99) }, uMA: { value: 0 } };
  mat.onBeforeCompile = (s) => {
    Object.assign(s.uniforms, U);
    s.vertexShader = s.vertexShader
      .replace('#include <common>', /* glsl */`#include <common>
        uniform float uT; uniform vec2 uM; uniform float uMA;
        float silk(vec2 p) {
          float t = uT;
          float h = sin(p.x * .42 + p.y * .22 + t * .45) * 1.6
                  + sin(p.x * .23 - p.y * .41 - t * .33) * 1.2
                  + sin((p.x + p.y) * .7 + t * .7) * .28;
          vec2 d = p - uM;
          h += exp(-dot(d, d) * .04) * 1.4 * uMA;
          return h;
        }`)
      .replace('#include <beginnormal_vertex>', /* glsl */`
        vec2 q = position.xy; float e = .08; float h0 = silk(q);
        vec3 objectNormal = normalize(vec3(-(silk(q + vec2(e, 0.)) - h0) / e, -(silk(q + vec2(0., e)) - h0) / e, 1.));
        #ifdef USE_TANGENT
          vec3 objectTangent = vec3(tangent.xyz);
        #endif`)
      .replace('#include <begin_vertex>', 'vec3 transformed = vec3(position.xy, h0);');
  };
  const sheet = new THREE.Mesh(geo, mat);
  sheet.rotation.set(-0.85, rtl ? -0.1 : 0.1, rtl ? -0.4 : 0.4);
  sheet.position.set(0, -1, -2);
  scene.add(sheet);

  const resize = () => {
    const w = innerWidth, h = innerHeight;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.fov = w / h < 0.8 ? 55 : 35; // same fold size on tall phones and wide screens
    camera.updateProjectionMatrix();
  };

  // Pointer, read from the window: the satin lifts a little under it.
  const ptr = { x: 0, y: 0, tx: 0, ty: 0, a: 0, ta: 0 };
  const onMove = (e) => {
    ptr.tx = (e.clientX / innerWidth) * 2 - 1;
    ptr.ty = -((e.clientY / innerHeight) * 2 - 1);
    ptr.ta = 1;
  };

  let t = 0, last = performance.now();
  const draw = (dt) => {
    t += dt;
    const k = Math.min(1, dt * 2);
    ptr.x += (ptr.tx - ptr.x) * k; ptr.y += (ptr.ty - ptr.y) * k; ptr.a += (ptr.ta - ptr.a) * k * 0.5;
    U.uT.value = t;
    U.uM.value.set(ptr.x * 14, ptr.y * 9);
    U.uMA.value = ptr.a * Math.sin(t * 1.2);
    gold.position.set(Math.sin(t * 0.3) * 9, 3 + Math.cos(t * 0.22) * 3, 5);
    pale.position.set(-Math.cos(t * 0.2) * 8, -2 + Math.sin(t * 0.27) * 3, 5);
    camera.position.x = ptr.x * 0.6; camera.position.y = ptr.y * 0.4;
    camera.lookAt(0, 0, 0);
    renderer.render(scene, camera);
  };

  // If frames come slowly, draw fewer pixels, step by step.
  const levels = [scale, 0.6, 0.45].filter((v, i, a) => v <= scale && a.indexOf(v) === i);
  let level = 0, frames = 0, slow = 0;
  const loop = () => {
    const now = performance.now();
    const dt = Math.min((now - last) / 1000, 1 / 20);
    last = now;
    draw(dt);
    if (level < levels.length - 1) {
      frames++;
      if (dt > 1 / 42) slow++;
      if (frames === 60) {
        if (slow > 30) { scale = levels[++level]; renderer.setPixelRatio(scale); resize(); }
        frames = 0; slow = 0;
      }
    }
  };

  resize();
  addEventListener('resize', resize);
  if (still) {
    draw(4);
    host.classList.add('is-on');
    addEventListener('resize', () => draw(0));
    return;
  }
  draw(0);
  host.classList.add('is-on');
  if (fine) addEventListener('pointermove', onMove, { passive: true });
  const sync = () => {
    if (document.hidden) renderer.setAnimationLoop(null);
    else { last = performance.now(); renderer.setAnimationLoop(loop); }
  };
  document.addEventListener('visibilitychange', sync);
  sync();
}
