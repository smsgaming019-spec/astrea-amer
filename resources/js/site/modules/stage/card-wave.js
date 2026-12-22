// Homepage: the matte ASTREA card floating in a full-screen field of stars
// that stream slowly toward the viewer (owner choice 2026-12-22; the older
// tile field stays available as mode 'tiles'). The card follows the pointer,
// a gold light follows the pointer, and every few seconds gold NFC rings
// leave the card. Scrolling turns the card over and lifts the camera.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { env, makeRenderer, fit, pointer, scroller, loop, keyed } from './common.js';
import { cardFace } from './card-face.js';
import { makeSky } from './sky.js';

export function initCardWave(host, mode = 'tiles') {
  const { still, small, fine, rtl } = env();
  const side = rtl ? -1 : 1;                      // the card sits opposite the headline
  let renderer;
  try { renderer = makeRenderer(host, { small }); } catch { return false; }
  renderer.toneMappingExposure = 1.05;

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0x141213);
  scene.fog = new THREE.Fog(0x141213, 14, 34);
  const pm = new THREE.PMREMGenerator(renderer);
  scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.4;
  pm.dispose();
  const camera = new THREE.PerspectiveCamera(32, 1, 0.1, 100);

  scene.add(new THREE.AmbientLight(0xffffff, 0.15));
  const key = new THREE.DirectionalLight(0xfff3e0, 1.6); key.position.set(-4, 8, 6); scene.add(key);
  const rim = new THREE.DirectionalLight(0xc9d4ff, 0.6); rim.position.set(6, 3, -6); scene.add(rim);
  const glow = new THREE.PointLight(0xc39956, 9, 12, 1.8); scene.add(glow);

  // ---- Tiles ----
  const COLS = small ? 22 : 38, ROWS = small ? 18 : 26, GAP = 0.62;
  const tiles = new THREE.InstancedMesh(
    new RoundedBoxGeometry(0.54, 0.5, 0.54, 2, 0.09),
    new THREE.MeshStandardMaterial({ color: 0xffffff, metalness: 0.85, roughness: 0.32 }),
    COLS * ROWS,
  );
  tiles.instanceColor = new THREE.InstancedBufferAttribute(new Float32Array(COLS * ROWS * 3), 3);
  const field = new THREE.Group(); field.add(tiles); scene.add(field);
  field.position.set(small ? 0 : 2.6 * side, small ? -4 : -4.5, -8);
  // Any mode but 'tiles' swaps the tile field for a full-screen sky of points.
  const sky = mode === 'tiles' ? null
    : makeSky(mode, { small, px: renderer.getPixelRatio(), center: { x: small ? 0 : 3.1 * side, y: small ? -3.25 : 0.5 } });
  if (sky) { field.visible = false; scene.add(sky.points); }
  const base = [];
  for (let r = 0; r < ROWS; r++) for (let c = 0; c < COLS; c++) base.push([(c - COLS / 2) * GAP, (r - ROWS / 2) * GAP]);
  const dummy = new THREE.Object3D(), col = new THREE.Color();
  const graphite = new THREE.Color(0x2b2728), silver = new THREE.Color(0x8d8a86), gold = new THREE.Color(0xc39956);
  const ripple = { x: 2.2 * side, z: 3.2, t: -10 };
  const S = THREE.MathUtils.smoothstep;
  function waves(t) {
    let i = 0;
    for (const [x, z] of base) {
      const strong = S(x * side, -10, 10);           // stronger away from the headline
      let y = (Math.sin(x * 0.55 + t * 0.9) * 0.32 + Math.sin(z * 0.7 + t * 0.65 + x * 0.2) * 0.26) * (0.35 + strong * 1.1);
      const age = t - ripple.t, d = Math.hypot(x - ripple.x, z - ripple.z);
      const ring = Math.exp(-Math.pow(d - age * 3.2, 2) * 1.4) * Math.max(0, 1 - age / 4);
      y += ring * 0.9;
      dummy.position.set(x, y, z);
      dummy.rotation.set(Math.sin(z * 0.4 + t * 0.6) * 0.12 * strong, 0, Math.cos(x * 0.5 + t * 0.5) * 0.1 * strong);
      dummy.updateMatrix();
      tiles.setMatrixAt(i, dummy.matrix);
      const lift = THREE.MathUtils.clamp((y + 0.4) / 1.4, 0, 1);
      col.copy(graphite).lerp(silver, lift * 0.55).lerp(gold, Math.min(1, ring * 1.4 + Math.max(0, lift - 0.72) * 1.6));
      tiles.setColorAt(i++, col);
    }
    tiles.instanceMatrix.needsUpdate = true;
    tiles.instanceColor.needsUpdate = true;
  }

  // ---- Card ----
  const edge = new THREE.MeshPhysicalMaterial({ color: 0x1b1819, roughness: 0.55, metalness: 0.2 });
  const front = new THREE.MeshPhysicalMaterial({ map: cardFace(false), roughness: 0.75, clearcoat: 0.25, clearcoatRoughness: 0.4 });
  const back = new THREE.MeshPhysicalMaterial({ map: cardFace(true), roughness: 0.75, clearcoat: 0.25, clearcoatRoughness: 0.4 });
  const card = new THREE.Mesh(new RoundedBoxGeometry(3.4, 2.15, 0.05, 6, 0.14), [edge, edge, edge, edge, front, back]);
  card.scale.setScalar(small ? 0.56 : 0.85);
  const rig = new THREE.Group(); rig.add(card); scene.add(rig);
  const rings = [0, 1, 2].map(() => {
    const m = new THREE.Mesh(new THREE.TorusGeometry(1, 0.008, 8, 128), new THREE.MeshBasicMaterial({ color: 0xc39956, transparent: true, opacity: 0 }));
    rig.add(m); return m;
  });

  // Poses by scroll (in viewport heights): hero, statement, then the field alone.
  const keys = small ? [
    { cam: [0, 0.4, 12.5], look: [0, -0.6, 0], pos: [0, -3.25, 0], rot: [-0.25, -0.35 * side, 0.06] },
    { cam: [0, 1.0, 12], look: [0, 0, 0], pos: [0, 1.6, -1], rot: [-0.2, Math.PI + 0.45 * side, -0.05] },
    { cam: [0, 4.5, 10], look: [0, -1, -2], pos: [0, 7, -4], rot: [-1.1, 0.2, 0.3] },
  ] : [
    { cam: [0, 0.6, 10.5], look: [0.4 * side, 0, 0], pos: [3.1 * side, 0.5, 0], rot: [-0.15, -0.45 * side, 0.08 * side] },
    { cam: [-1 * side, 1.4, 8.4], look: [0, 0, 0], pos: [-3.2 * side, 0.2, -1.6], rot: [-0.2, Math.PI + 0.55 * side, -0.05 * side] },
    { cam: [0, 4.5, 8.5], look: [0, -1, -2], pos: [6 * side, 5, -5], rot: [-1.1, 0.2, 0.3] },
  ];

  const ptr = pointer(fine), sc = scroller();
  fit(renderer, camera, host);
  let lastPulse = -10;
  function frame(t, once) {
    const m = ptr.update(t);
    const P = keyed(keys, Math.min(2, once ? sc.jump() : sc.update()));
    camera.position.set(P.cam[0] + m.x * 0.35, P.cam[1] + m.y * 0.25, P.cam[2]);
    camera.lookAt(P.look[0], P.look[1], P.look[2]);
    rig.position.set(P.pos[0], P.pos[1] + Math.sin(t * 0.8) * 0.06, P.pos[2]);
    rig.rotation.set(P.rot[0] - m.y * 0.35, P.rot[1] + m.x * 0.55, P.rot[2]);
    glow.position.set(m.x * 6, m.y * 4 + 1, 3.5);
    if (!once && t - lastPulse > 6) { lastPulse = t; ripple.t = t; }
    const age = t - lastPulse;
    rings.forEach((r, k) => {
      const a = age - k * 0.22;
      r.scale.setScalar(1.2 + Math.max(0, a) * 2.4);
      r.position.z = 0.05;
      r.material.opacity = !once && a > 0 && a < 1.6 ? (1 - a / 1.6) * 0.8 : 0;
    });
    if (sky) sky.update(t); else waves(t);
    renderer.render(scene, camera);
  }
  loop(renderer, frame, { still, host });
  return true;
}
