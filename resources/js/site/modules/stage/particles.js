// How it works / NFC: thousands of gold points draw the card, then turn into
// a phone, then into NFC rings as the visitor scrolls. The pointer pushes
// the points aside. One draw call, shaped on the GPU.
import * as THREE from 'three';
import { env, makeRenderer, fit, pointer, scroller, loop } from './common.js';

const rnd = (a, b) => a + Math.random() * (b - a);

function roundRectPoint(w, h, r, edgeBias) {
  if (Math.random() >= edgeBias) return [rnd(-w / 2, w / 2), rnd(-h / 2, h / 2)];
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

function shapes(N, side, small) {
  const card = new Float32Array(N * 3), phone = new Float32Array(N * 3), rings = new Float32Array(N * 3), dust = new Float32Array(N * 3);
  for (let i = 0; i < N; i++) {
    let x, y; const k = Math.random();
    if (k < 0.5) [x, y] = roundRectPoint(5.4, 3.4, 0.25, 0.55);
    else if (k < 0.68) { const t = rnd(-0.9, 0.9), rr = [0.28, 0.48, 0.68][i % 3]; x = -1.9 + Math.cos(t) * rr; y = -0.4 + Math.sin(t) * rr; }
    else if (k < 0.92) {
      const gx = Math.floor(rnd(0, 21)), gy = Math.floor(rnd(0, 21));
      const finder = (gx < 7 && gy > 13) || (gx > 13 && gy > 13) || (gx < 7 && gy < 7);
      if (finder || !((gx * 7 + gy * 13 + gx * gy) % 3)) { x = 0.75 + gx * 0.068; y = -0.45 + gy * 0.068; } else { x = rnd(-2.7, 2.7); y = rnd(-1.7, 1.7); }
    } else { x = 0.35; y = rnd(-1.2, 1.2); }
    card.set([x * side, y, rnd(-0.03, 0.03)], i * 3);

    const q = Math.random();
    if (q < 0.55) [x, y] = roundRectPoint(2.5, 5.0, 0.42, 0.7);
    else if (q < 0.75) { const row = Math.floor(rnd(0, 4)); x = rnd(-0.95, 0.95); y = 0.6 - row * 0.55 + rnd(-0.16, 0.16); }
    else if (q < 0.88) { const t = rnd(0, Math.PI * 2), r = Math.sqrt(Math.random()) * 0.32; x = Math.cos(t) * r; y = 1.5 + Math.sin(t) * r; }
    else { x = rnd(-0.4, 0.4); y = 2.32 + rnd(-0.04, 0.04); }
    phone.set([x + (small ? 0 : -5.4 * side), y, rnd(-0.03, 0.03)], i * 3);

    const ring = Math.floor(Math.random() * 7), t = Math.random() * Math.PI * 2, r = 0.4 + ring * 0.42 + rnd(-0.02, 0.02);
    rings.set([Math.cos(t) * r + (small ? -0 : 0.4 * side), Math.sin(t) * r, Math.sin(t * 3 + ring) * 0.25], i * 3);

    dust.set([rnd(-14, 14), rnd(-7, 7), rnd(-10, -2)], i * 3);
  }
  return [card, phone, rings, dust];
}

export function initParticles(host) {
  const { still, small, fine, rtl } = env();
  const side = rtl ? -1 : 1;
  const N = small ? 8000 : 22000;
  let renderer;
  try { renderer = makeRenderer(host, { small }); } catch { return false; }
  renderer.toneMapping = THREE.NoToneMapping;
  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0x141213);
  const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 100);
  camera.position.set(0, 0, small ? 15 : 11);

  const S = shapes(N, side, small);
  const geo = new THREE.BufferGeometry();
  const pos = new THREE.BufferAttribute(S[0].slice(), 3);
  geo.setAttribute('position', pos);
  const from = new THREE.BufferAttribute(S[0].slice(), 3), to = new THREE.BufferAttribute(S[0].slice(), 3);
  geo.setAttribute('aFrom', from);
  geo.setAttribute('aTo', to);
  const seed = new Float32Array(N); for (let i = 0; i < N; i++) seed[i] = Math.random();
  geo.setAttribute('aSeed', new THREE.BufferAttribute(seed, 1));
  geo.boundingSphere = new THREE.Sphere(new THREE.Vector3(), 40);

  const mat = new THREE.ShaderMaterial({
    transparent: true, depthWrite: false, blending: THREE.AdditiveBlending,
    uniforms: { uMix: { value: 1 }, uTime: { value: 0 }, uMouse: { value: new THREE.Vector3(99, 99, 0) }, uPx: { value: renderer.getPixelRatio() }, uPulse: { value: 1 }, uOrigin: { value: new THREE.Vector2(-1.9 * side, -0.4) } },
    vertexShader: `
      attribute vec3 aFrom; attribute vec3 aTo; attribute float aSeed;
      uniform float uMix, uTime, uPx, uPulse; uniform vec3 uMouse; uniform vec2 uOrigin;
      varying float vSeed; varying float vGlow;
      void main(){
        float m = smoothstep(0.0, 1.0, clamp(uMix * 1.4 - aSeed * 0.4, 0.0, 1.0));
        vec3 p = mix(aFrom, aTo, m);
        p += vec3(sin(aSeed * 40.0), cos(aSeed * 31.0), sin(aSeed * 17.0)) * sin(m * 3.14159) * 1.6;
        p += vec3(sin(uTime * .6 + aSeed * 20.), cos(uTime * .5 + aSeed * 13.), 0.) * 0.025;
        vec2 d = p.xy - uMouse.xy; float near = smoothstep(1.4, 0.0, length(d));
        p.xy += normalize(d + 1e-4) * near * 0.55; p.z += near * 0.6;
        float r = length(p.xy - uOrigin);
        vGlow = exp(-pow(r - uPulse * 9.0, 2.0) * 6.0) * (1.0 - uPulse);
        p.z += vGlow * 0.35;
        vec4 mv = modelViewMatrix * vec4(p, 1.0);
        gl_Position = projectionMatrix * mv;
        gl_PointSize = (1.6 + aSeed * 2.2 + vGlow * 3.0) * uPx * (9.0 / -mv.z);
        vSeed = aSeed;
      }`,
    fragmentShader: `
      varying float vSeed; varying float vGlow;
      void main(){
        float a = smoothstep(.5, .0, length(gl_PointCoord - .5));
        vec3 col = mix(vec3(0.765, 0.6, 0.337), vec3(0.957, 0.937, 0.902), step(0.86, vSeed));
        gl_FragColor = vec4(col, a * (0.55 + vGlow));
      }`,
  });
  const rig = new THREE.Group();
  rig.add(new THREE.Points(geo, mat));
  scene.add(rig);
  rig.position.set(small ? 0 : 2.6 * side, small ? -1.9 : 0, 0);
  if (small) rig.scale.setScalar(0.6);

  const ptr = pointer(fine), sc = scroller();
  const ray = new THREE.Raycaster(), plane = new THREE.Plane(new THREE.Vector3(0, 0, 1), 0), hit = new THREE.Vector3();
  fit(renderer, camera, host);

  let stage = 0, morphAt = -10, lastPulse = 0;
  function setStage(s, t) {
    if (s === stage) return;
    // Start from where the points are now, so a quick scroll never jumps.
    const m = Math.min(1, (t - morphAt) / 1.4);
    for (let i = 0; i < pos.array.length; i++) pos.array[i] = from.array[i] + (to.array[i] - from.array[i]) * m;
    from.array.set(pos.array); from.needsUpdate = true;
    to.array.set(S[s]); to.needsUpdate = true;
    stage = s; morphAt = t;
  }
  function frame(t, once) {
    const p = once ? sc.jump() : sc.update(0.2);
    setStage(Math.min(3, Math.round(p * 0.8)), once ? -10 : t);
    const m = once ? 1 : Math.min(1, (t - morphAt) / 1.4);
    mat.uniforms.uMix.value = m;
    mat.uniforms.uTime.value = t;
    if (!once && stage === 0 && t - lastPulse > 5) lastPulse = t;
    mat.uniforms.uPulse.value = once || stage !== 0 ? 1 : Math.min(1, (t - lastPulse) / 2.2);
    const mo = ptr.update(t);
    if (fine && ptr.active) {
      ray.setFromCamera(mo, camera);
      if (ray.ray.intersectPlane(plane, hit)) mat.uniforms.uMouse.value.copy(rig.worldToLocal(hit.clone()));
    }
    rig.rotation.y = mo.x * 0.35 + Math.sin(t * 0.3) * 0.08;
    rig.rotation.x = -mo.y * 0.2;
    camera.position.y = -Math.min(p, 4) * 0.3;
    renderer.render(scene, camera);
  }
  loop(renderer, frame, { still, host });
  return true;
}
