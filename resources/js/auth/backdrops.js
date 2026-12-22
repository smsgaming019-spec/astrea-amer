// Sign-in backgrounds made of gold points (one draw call each, shaped on the
// GPU). They sit fixed behind the form, never take a click, pause when the
// tab is hidden, and draw one still frame for reduced motion.
//   dust  - gold dust floating in depth; the pointer pushes it aside
//   rings - NFC rings of gold points that open out from behind the form
//   card  - the ASTREA card drawn in gold points, tilting with the pointer
import * as THREE from 'three';
import { env, makeRenderer, fit, pointer, loop } from '../site/modules/stage/common.js';

const rnd = (a, b) => a + Math.random() * (b - a);

function outline(w, h, r) {
  // A point on the outline of a rounded rectangle.
  const seg = [w - 2 * r, Math.PI * r / 2, h - 2 * r, Math.PI * r / 2, w - 2 * r, Math.PI * r / 2, h - 2 * r, Math.PI * r / 2];
  let s = Math.random() * seg.reduce((a, b) => a + b, 0), i = 0;
  while (s > seg[i]) s -= seg[i++];
  const hw = w / 2, hh = h / 2;
  const arc = (cx, cy, a0) => [cx + Math.cos(a0 + s / r) * r, cy + Math.sin(a0 + s / r) * r];
  return [
    () => [-hw + r + s, -hh], () => arc(hw - r, -hh + r, -Math.PI / 2), () => [hw, -hh + r + s], () => arc(hw - r, hh - r, 0),
    () => [hw - r - s, hh], () => arc(-hw + r, hh - r, Math.PI / 2), () => [-hw, hh - r - s], () => arc(-hw + r, -hh + r, Math.PI),
  ][i]();
}

function points(kind, N, small) {
  const p = new Float32Array(N * 3);
  for (let i = 0; i < N; i++) {
    let x, y, z;
    if (kind === 'dust') {
      x = rnd(-14, 14); y = rnd(-9, 9); z = rnd(-8, 4);
    } else if (kind === 'rings') {
      const ring = Math.floor(Math.random() * 9), t = Math.random() * Math.PI * 2;
      const r = (small ? 1.6 : 2.6) + ring * (small ? 0.55 : 0.8) + rnd(-0.03, 0.03);
      x = Math.cos(t) * r; y = Math.sin(t) * r; z = Math.sin(t * 2 + ring) * 0.3;
    } else {
      const k = Math.random(), W = 8.6, H = 5.4;
      if (k < 0.55) [x, y] = outline(W, H, 0.4);
      else if (k < 0.7) { const t = rnd(-0.9, 0.9), rr = [0.45, 0.75, 1.05][i % 3]; x = -2.9 + Math.cos(t) * rr; y = -0.7 + Math.sin(t) * rr; }
      else if (k < 0.92) {
        const gx = Math.floor(rnd(0, 21)), gy = Math.floor(rnd(0, 21));
        const finder = (gx < 7 && gy > 13) || (gx > 13 && gy > 13) || (gx < 7 && gy < 7);
        if (finder || !((gx * 7 + gy * 13 + gx * gy) % 3)) { x = 1.2 + gx * 0.11; y = -0.75 + gy * 0.11; } else { x = rnd(-4.2, 4.2); y = rnd(-2.6, 2.6); }
      } else { x = 0.55; y = rnd(-1.9, 1.9); }
      z = rnd(-0.04, 0.04);
    }
    p.set([x, y, z], i * 3);
  }
  return p;
}

export function initBackdrop(host, kind) {
  const { still, small, fine } = env();
  const N = kind === 'dust' ? (small ? 5000 : 12000) : (small ? 7000 : 16000);
  let renderer;
  try { renderer = makeRenderer(host, { small, clear: 0x161314 }); } catch { return false; }
  renderer.toneMapping = THREE.NoToneMapping;
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
  camera.position.set(0, 0, small ? 17 : 13);

  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.BufferAttribute(points(kind, N, small), 3));
  const seed = new Float32Array(N); for (let i = 0; i < N; i++) seed[i] = Math.random();
  geo.setAttribute('aSeed', new THREE.BufferAttribute(seed, 1));
  geo.boundingSphere = new THREE.Sphere(new THREE.Vector3(), 40);

  const mat = new THREE.ShaderMaterial({
    transparent: true, depthWrite: false, blending: THREE.AdditiveBlending,
    uniforms: {
      uTime: { value: 0 }, uPx: { value: renderer.getPixelRatio() }, uMouse: { value: new THREE.Vector2(99, 99) },
      uKind: { value: { dust: 0, rings: 1, card: 2 }[kind] ?? 0 },
    },
    vertexShader: `
      attribute float aSeed; uniform float uTime, uPx, uKind; uniform vec2 uMouse;
      varying float vSeed; varying float vGlow;
      void main(){
        vec3 p = position;
        if (uKind < 0.5) {
          // dust: rises slowly and wraps, with a soft sideways sway
          p.y = mod(p.y + uTime * (0.15 + aSeed * 0.25) + 9.0, 18.0) - 9.0;
          p.x += sin(uTime * 0.3 + aSeed * 30.0) * 0.4;
          vGlow = 0.0;
        } else if (uKind < 1.5) {
          // rings: a pulse travels outward every 5 s, the rings turn slowly
          float a = uTime * 0.05 * (mod(aSeed * 9.0, 2.0) < 1.0 ? 1.0 : -1.0);
          p.xy = mat2(cos(a), -sin(a), sin(a), cos(a)) * p.xy;
          float r = length(p.xy), wave = mod(uTime, 5.0) * 3.2;
          vGlow = exp(-pow(r - wave, 2.0) * 1.5) * (1.0 - mod(uTime, 5.0) / 5.0);
          p.z += vGlow * 0.6;
        } else {
          p += vec3(sin(uTime * .6 + aSeed * 20.), cos(uTime * .5 + aSeed * 13.), 0.) * 0.03;
          vGlow = 0.0;
        }
        vec4 mv = modelViewMatrix * vec4(p, 1.0);
        // the pointer pushes points aside (screen space)
        vec4 clip = projectionMatrix * mv; vec2 ndc = clip.xy / clip.w;
        vec2 d = ndc - uMouse; float near = smoothstep(0.22, 0.0, length(d));
        mv.xy += normalize(d + 1e-4) * near * 0.9;
        gl_Position = projectionMatrix * mv;
        gl_PointSize = (1.5 + aSeed * (uKind < 0.5 ? 3.6 : 2.2) + vGlow * 3.0) * uPx * (10.0 / -mv.z);
        vSeed = aSeed;
      }`,
    fragmentShader: `
      varying float vSeed; varying float vGlow;
      void main(){
        float a = smoothstep(.5, .0, length(gl_PointCoord - .5));
        vec3 col = mix(vec3(0.765, 0.6, 0.337), vec3(0.957, 0.937, 0.902), step(0.88, vSeed));
        gl_FragColor = vec4(col, a * (0.5 + vGlow));
      }`,
  });
  const cloud = new THREE.Points(geo, mat);
  scene.add(cloud);
  if (kind === 'card' && small) cloud.scale.setScalar(0.62);

  const ptr = pointer(fine);
  fit(renderer, camera, host);
  function frame(t) {
    mat.uniforms.uTime.value = t;
    const m = ptr.update(t);
    if (fine && ptr.active) mat.uniforms.uMouse.value.copy(m);
    cloud.rotation.y = m.x * (kind === 'card' ? 0.45 : 0.15) + (kind === 'card' ? Math.sin(t * 0.3) * 0.1 : 0);
    cloud.rotation.x = -m.y * (kind === 'card' ? 0.3 : 0.1);
    renderer.render(scene, camera);
  }
  loop(renderer, frame, { still, host });
  return true;
}
