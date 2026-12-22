// Full-screen backgrounds of points (one draw call, shaped on the GPU): behind
// the homepage card (warp) and on Plans, Demos, About, FAQ and Contact (galaxy).
//   stars - a deep field of white and gold stars that twinkle and drift
//   warp  - stars streaming slowly toward the viewer
//   galaxy - a slow gold-and-white spiral galaxy behind the card
//   dust  - gold dust rising through the screen
//   rings - wide NFC rings of gold points around the card, pulsing outward
import * as THREE from 'three';

const rnd = (a, b) => a + Math.random() * (b - a);

export function makeSky(kind, { small, px, center }) {
  const N = { stars: small ? 8000 : 14000, warp: small ? 6000 : 10000, dust: small ? 4000 : 10000, rings: small ? 6000 : 14000, galaxy: small ? 9000 : 22000 }[kind] ?? 6000;
  const pos = new Float32Array(N * 3), seed = new Float32Array(N);
  for (let i = 0; i < N; i++) {
    let x, y, z;
    if (kind === 'rings') {
      const ring = Math.floor(Math.random() * 12), t = Math.random() * Math.PI * 2, r = 1.6 + ring * 0.85 + rnd(-0.03, 0.03);
      x = Math.cos(t) * r + center.x; y = Math.sin(t) * r + center.y; z = -3 + Math.sin(t * 2 + ring) * 0.3;
    } else if (kind === 'galaxy') {
      const arm = i % 3, d = Math.pow(Math.random(), 1.6) * 16, a = arm * 2.094 + d * 0.42 + rnd(-0.35, 0.35) * (1 + d * 0.05);
      x = Math.cos(a) * d + rnd(-0.4, 0.4); y = Math.sin(a) * d * 0.42 + rnd(-0.3, 0.3); z = -12 + rnd(-0.6, 0.6) * (1 - d / 18);
      pos.set([x, y, z], i * 3); seed[i] = Math.random() * 0.999 + (d < 2.5 ? 0 : 0); continue;
    } else if (kind === 'dust') {
      x = rnd(-20, 20); y = rnd(-12, 12); z = rnd(-14, 3);
    } else {
      // a deep box in front of and behind the card, wider than the screen
      x = rnd(-30, 30); y = rnd(-20, 20); z = rnd(-60, 4);
    }
    pos.set([x, y, z], i * 3);
    seed[i] = Math.random();
  }
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.BufferAttribute(pos, 3));
  geo.setAttribute('aSeed', new THREE.BufferAttribute(seed, 1));
  geo.boundingSphere = new THREE.Sphere(new THREE.Vector3(), 100);
  const mat = new THREE.ShaderMaterial({
    transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, fog: false,
    uniforms: {
      uTime: { value: 0 }, uPx: { value: px }, uKind: { value: { stars: 0, warp: 1, dust: 2, rings: 3, galaxy: 4 }[kind] ?? 0 },
      uCenter: { value: new THREE.Vector2(center.x, center.y) }, uBoost: { value: 1 },
    },
    vertexShader: `
      attribute float aSeed; uniform float uTime, uPx, uKind; uniform vec2 uCenter;
      varying float vSeed; varying float vGlow; varying float vFade;
      void main(){
        vec3 p = position; vGlow = 0.0; vFade = 1.0;
        if (uKind < 0.5) {
          p.x += uTime * (0.05 + aSeed * 0.1);
          p.x = mod(p.x + 40.0, 80.0) - 40.0;
          vGlow = pow(0.5 + 0.5 * sin(uTime * (1.0 + aSeed * 3.0) + aSeed * 60.0), 6.0);
        } else if (uKind < 1.5) {
          p.z = mod(p.z + uTime * (2.0 + aSeed * 3.0) + 60.0, 64.0) - 60.0;
          vFade = smoothstep(-60.0, -40.0, p.z) * smoothstep(4.0, 0.0, p.z);
        } else if (uKind < 2.5) {
          p.y = mod(p.y + uTime * (0.2 + aSeed * 0.35) + 12.0, 24.0) - 12.0;
          p.x += sin(uTime * 0.3 + aSeed * 30.0) * 0.5;
        } else if (uKind > 3.5) {
          // galaxy: turns slowly about its centre, tilted toward the viewer
          float a = -uTime * 0.03 * (1.0 + 4.0 / (length(p.xy) + 2.0));
          p.xy = mat2(cos(a), -sin(a), sin(a), cos(a)) * vec2(p.x, p.y / 0.42); p.y *= 0.42;
          vGlow = pow(0.5 + 0.5 * sin(uTime * (1.0 + aSeed * 2.0) + aSeed * 40.0), 8.0) * 0.6;
        } else {
          vec2 q = p.xy - uCenter;
          float a = uTime * 0.04 * (mod(aSeed * 9.0, 2.0) < 1.0 ? 1.0 : -1.0);
          q = mat2(cos(a), -sin(a), sin(a), cos(a)) * q;
          float r = length(q), w = mod(uTime, 6.0) * 3.0;
          vGlow = exp(-pow(r - w, 2.0) * 1.2) * (1.0 - mod(uTime, 6.0) / 6.0);
          p.xy = q + uCenter; p.z += vGlow * 0.6;
        }
        vec4 mv = modelViewMatrix * vec4(p, 1.0);
        gl_Position = projectionMatrix * mv;
        float size = uKind < 0.5 ? 1.2 + aSeed * 2.6 + vGlow * 3.0 : (uKind < 1.5 ? 1.4 + aSeed * 2.4 : (uKind < 2.5 ? 1.5 + aSeed * 3.4 : 1.5 + aSeed * 2.2 + vGlow * 3.0));
        gl_PointSize = size * uPx * (uKind < 1.5 ? clamp(30.0 / -mv.z, 0.8, 4.0) : 12.0 / -mv.z);
        vSeed = aSeed;
      }`,
    fragmentShader: `
      uniform float uKind, uBoost; varying float vSeed; varying float vGlow; varying float vFade;
      void main(){
        float a = smoothstep(.5, .0, length(gl_PointCoord - .5));
        vec3 gold = vec3(0.765, 0.6, 0.337), ivory = vec3(0.957, 0.937, 0.902);
        vec3 col = uKind < 1.5 ? mix(ivory, gold, step(0.62, vSeed)) : mix(gold, ivory, step(0.88, vSeed));
        gl_FragColor = vec4(col, min(1.0, a * ((uKind < 1.5 ? 0.75 : 0.45) + vGlow * 0.8) * vFade * uBoost));
      }`,
  });
  const points = new THREE.Points(geo, mat);
  points.frustumCulled = false;
  return { points, mat, update(t) { mat.uniforms.uTime.value = t; } };
}

// The sky on its own, full screen, for pages without the card. The pointer
// tilts it a little; scrolling lifts the camera slowly.
export function initSky(host, kind, { env, makeRenderer, fit, pointer, scroller, loop }) {
  const { still, small, fine } = env();
  let renderer;
  try { renderer = makeRenderer(host, { small }); } catch { return false; }
  renderer.toneMapping = THREE.NoToneMapping;
  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0x141213);
  const camera = new THREE.PerspectiveCamera(35, 1, 0.1, 120);
  camera.position.set(0, 0, small ? 16 : 12.5);
  const sky = makeSky(kind, { small, px: renderer.getPixelRatio(), center: { x: 0, y: 0 } });
  const rig = new THREE.Group(); rig.add(sky.points); scene.add(rig);
  if (kind === 'galaxy') rig.scale.setScalar(small ? 1.1 : 1.7);
  sky.mat.uniforms.uBoost.value = kind === 'stars' ? 1.2 : 2.2;
  sky.mat.uniforms.uPx.value *= kind === 'stars' ? 1 : 1.5;
  const ptr = pointer(fine), sc = scroller();
  fit(renderer, camera, host);
  loop(renderer, (t, once) => {
    const m = ptr.update(t);
    const p = once ? sc.jump() : sc.update();
    rig.rotation.y = m.x * 0.12; rig.rotation.x = -m.y * 0.08 + Math.min(p, 4) * 0.05;
    camera.position.y = -Math.min(p, 4) * 0.4;
    sky.update(t);
    renderer.render(scene, camera);
  }, { still, host });
  return true;
}
