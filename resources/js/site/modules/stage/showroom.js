// Products: a dark showroom. The white acrylic stand, at real size with the
// ASTREA logo in the middle of its panel, stands under one light from above
// over a black mirror floor (a plain dark floor on phones). The pointer turns it.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { Reflector } from 'three/examples/jsm/objects/Reflector.js';
import { env, makeRenderer, fit, pointer, scroller, loop, keyed } from './common.js';

export function initShowroom(host) {
  const { still, small, fine, rtl } = env();
  const side = rtl ? -1 : 1;
  let renderer;
  try { renderer = makeRenderer(host, { small, clear: 0x0f0d0e, shadows: !small }); } catch { return null; }

  const scene = new THREE.Scene();
  scene.background = new THREE.Color(0x0f0d0e);
  scene.fog = new THREE.Fog(0x0f0d0e, 10, 26);
  const pm = new THREE.PMREMGenerator(renderer);
  scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.6;
  pm.dispose();
  const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 100);

  // Floor: a faint mirror on larger screens, plain satin on phones.
  if (!small) {
    const mirror = new Reflector(new THREE.CircleGeometry(30, 64), { textureWidth: 640, textureHeight: 400, color: 0x2a2627 });
    mirror.rotation.x = -Math.PI / 2; scene.add(mirror);
  }
  const veil = new THREE.Mesh(new THREE.CircleGeometry(30, 64), new THREE.MeshStandardMaterial({ color: 0x141213, roughness: 0.6, metalness: 0.2, transparent: !small, opacity: small ? 1 : 0.82 }));
  veil.rotation.x = -Math.PI / 2; veil.position.y = 0.002; veil.receiveShadow = true; scene.add(veil);

  const spot = new THREE.SpotLight(0xfff4e2, 170, 24, 0.42, 0.6, 1.6);
  spot.position.set(1.5, 8, 4);
  if (!small) { spot.castShadow = true; spot.shadow.mapSize.set(512, 512); spot.shadow.bias = -0.0004; }
  scene.add(spot, spot.target);
  const rimGold = new THREE.PointLight(0xc39956, 26, 12, 1.4); scene.add(rimGold);
  scene.add(new THREE.HemisphereLight(0xffffff, 0x1a1617, 0.5));
  // A soft key from the front so the white stand reads white and the print reads clearly.
  const front = new THREE.DirectionalLight(0xfff6ea, 1.6); front.position.set(2, 5, 9); scene.add(front);

  // One gold arc on the floor under the product.
  const halo = new THREE.Mesh(new THREE.RingGeometry(2.35, 2.37, 160), new THREE.MeshBasicMaterial({ color: 0xc39956, transparent: true, opacity: 0.6 }));
  halo.rotation.x = -Math.PI / 2; halo.position.y = 0.01; scene.add(halo);

  // White acrylic L-stand: flat base, slightly reclined panel, rounded corners.
  const acrylic = new THREE.MeshPhysicalMaterial({ color: 0xffffff, roughness: 0.22, clearcoat: 1, clearcoatRoughness: 0.15 });
  // Real sizes, 1 unit = 4 cm (same as the product page's stand model):
  // panel 10 × 14 cm, base 10 × 4.5 cm, 3 mm thick, leaning back 9° over the base.
  const U = 1 / 4, W = 10 * U, H = 14 * U, D = 4.5 * U, T = 0.3 * U, LEAN = THREE.MathUtils.degToRad(9);
  const stand = new THREE.Group();
  const base = new THREE.Mesh(new RoundedBoxGeometry(W, T, D, 4, T / 2), acrylic);
  base.position.set(0, T / 2, 0);
  const lean = new THREE.Group();                       // pivots on the panel's bottom edge
  lean.position.set(0, T, D / 2 - T / 2);          // front edge: the base reaches back under the lean
  lean.rotation.x = -LEAN;
  const panel = new THREE.Mesh(new RoundedBoxGeometry(W, H, T, 4, T / 2), acrylic);
  panel.position.set(0, H / 2, 0);
  lean.add(panel);
  [base, panel].forEach((m) => { m.castShadow = true; m.receiveShadow = true; });
  stand.add(base, lean);

  // The official ASTREA logo printed in the middle of the panel (ink on white,
  // a Brand Book colourway), 46% of the panel width, aspect kept.
  const logoTex = new THREE.TextureLoader().load('/brand/astrea-logo-ink.png');
  logoTex.colorSpace = THREE.SRGBColorSpace;
  logoTex.anisotropy = 8;
  const LW = W * 0.46, LH = LW * (545 / 565);
  const logo = new THREE.Mesh(new THREE.PlaneGeometry(LW, LH), new THREE.MeshStandardMaterial({ map: logoTex, transparent: true, roughness: 0.6 }));
  logo.position.set(0, H / 2, T / 2 + 0.003);
  lean.add(logo);
  const product = new THREE.Group(); product.add(stand); scene.add(product);
  if (small) stand.scale.setScalar(0.8);

  // Camera per scroll position: hero, then the product moves aside, then away.
  const keys = small ? [
    { pos: [0, 2.6, 17], look: [0, 3.4, 0], at: [0, 0, 0] },
    { pos: [0, 2.4, 15], look: [0, 1.8, 0], at: [0, 0, 0] },
    { pos: [0, 6, 10], look: [0, 0, -2], at: [0, 0, -4] },
  ] : [
    { pos: [0, 2.6, 14], look: [-1.2 * side, 1.6, 0], at: [2.4 * side, 0, 0] },
    { pos: [0.4 * side, 2.4, 12.5], look: [1.4 * side, 1.5, 0], at: [-2.3 * side, 0, 0.4] },
    { pos: [0, 5.5, 9], look: [0, 0.2, -2], at: [3.2 * side, 0, -3] },
  ];

  const ptr = pointer(fine), sc = scroller();
  let yaw = 0;
  fit(renderer, camera, host);

  function frame(t, once) {
    const m = ptr.update(t);
    const P = keyed(keys, Math.min(2, (once ? sc.jump() : sc.update(0.07)) * 0.9));
    camera.position.set(P.pos[0] + m.x * 0.6, P.pos[1] + m.y * 0.3, P.pos[2]);
    camera.lookAt(P.look[0], P.look[1], P.look[2]);
    product.position.set(P.at[0], P.at[1], P.at[2]);
    const target = (once ? -0.35 * side : Math.sin(t * 0.25) * 0.45 - 0.2 * side) + m.x * 0.5;
    yaw += (target - yaw) * (once ? 1 : 0.05);
    product.rotation.y = yaw;
    halo.position.set(product.position.x, 0.01, product.position.z);
    halo.material.opacity = once ? 0.5 : 0.45 + Math.sin(t * 1.2) * 0.2;
    spot.target.position.copy(product.position);
    rimGold.position.set(product.position.x - 2.5 * side + m.x * 1.5, 2.6, product.position.z - 2.6);
    renderer.render(scene, camera);
  }
  loop(renderer, frame, { still, host });

  return true;
}
