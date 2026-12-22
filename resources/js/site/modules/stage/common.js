// Shared plumbing for the 3D backgrounds behind the public pages.
// One fixed canvas behind the content: it never takes a click, pauses when
// the tab is hidden, draws fewer pixels on phones, and draws one still frame
// when the visitor asks for reduced motion.
import * as THREE from 'three';

export function canWebGL() {
  try {
    return !!(window.WebGL2RenderingContext && document.createElement('canvas').getContext('webgl2'));
  } catch { return false; }
}

export const env = () => ({
  still: matchMedia('(prefers-reduced-motion: reduce)').matches,
  small: matchMedia('(max-width: 760px)').matches,
  fine: matchMedia('(hover: hover) and (pointer: fine)').matches,
  rtl: document.documentElement.dir === 'rtl',
});

export function makeRenderer(host, { small, clear = 0x141213, shadows = false } = {}) {
  const renderer = new THREE.WebGLRenderer({ antialias: !small, powerPreference: 'high-performance', alpha: false });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, small ? 1.5 : 2));
  renderer.setClearColor(clear, 1);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  if (shadows) { renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFSoftShadowMap; }
  const canvas = renderer.domElement;
  canvas.setAttribute('aria-hidden', 'true');
  host.appendChild(canvas);
  return renderer;
}

// Size from the host box (it is fixed to the viewport). Phones change the
// viewport height while scrolling (address bar); only react to width changes
// there, so the scene does not jump.
export function fit(renderer, camera, host, onResize) {
  let lastW = 0;
  const size = () => {
    const w = host.clientWidth, h = host.clientHeight || window.innerHeight;
    if (w === lastW && Math.abs(renderer.domElement.height / renderer.getPixelRatio() - h) < 140) return;
    lastW = w;
    renderer.setSize(w, h, false);
    renderer.domElement.style.width = '100%';
    renderer.domElement.style.height = '100%';
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
    onResize?.(w, h);
  };
  size();
  new ResizeObserver(size).observe(host);
}

// Pointer position in -1..1, eased. Touch devices get a slow idle drift instead.
export function pointer(fine) {
  const raw = new THREE.Vector2(), smooth = new THREE.Vector2();
  let active = false;
  if (fine) {
    addEventListener('pointermove', (e) => {
      active = true;
      raw.set(e.clientX / innerWidth * 2 - 1, -(e.clientY / innerHeight) * 2 + 1);
    }, { passive: true });
  }
  return {
    smooth,
    get active() { return active; },
    update(t) {
      if (!fine) raw.set(Math.sin(t * 0.21) * 0.35, Math.cos(t * 0.17) * 0.2);
      smooth.lerp(raw, 0.06);
      return smooth;
    },
  };
}

// Page scroll in viewport heights, eased.
export function scroller() {
  let target = 0, now = 0;
  const read = () => { target = window.scrollY / Math.max(1, window.innerHeight); };
  read();
  addEventListener('scroll', read, { passive: true });
  return {
    get raw() { return target; },
    update(k = 0.08) { now += (target - now) * k; return now; },
    jump() { read(); now = target; return now; },
  };
}

// Run the frame loop only while the tab is visible. With reduced motion,
// draw once and redraw only on scroll / resize.
export function loop(renderer, frame, { still, host }) {
  const start = performance.now();
  const t = () => (performance.now() - start) / 1000;
  host.classList.add('is-on');
  if (still) {
    const once = () => frame(2, true);
    once();
    addEventListener('scroll', once, { passive: true });
    addEventListener('resize', once);
    return;
  }
  let on = true;
  document.addEventListener('visibilitychange', () => { on = !document.hidden; last = 0; });
  // Below the first screen the scene sits under the text veil, so it is
  // drawn at half rate there. On slow devices the resolution steps down
  // (never below 1x CSS pixels at half scale) until frames come in time.
  let n = 0, last = 0, slow = 0, ratio = renderer.getPixelRatio();
  renderer.setAnimationLoop((now) => {
    if (!on) return;
    n++;
    const half = window.scrollY > window.innerHeight * 1.2;
    if (half && n % 2) return;
    if (last) {
      const dt = now - last;
      slow = dt > (half ? 45 : 24) ? slow + 1 : Math.max(0, slow - 1);
      if (slow > 40 && ratio > 0.75) {
        ratio = Math.max(0.75, ratio * 0.8);
        renderer.setPixelRatio(ratio);
        const c = renderer.domElement;
        renderer.setSize(c.clientWidth, c.clientHeight, false);
        slow = 0;
      }
    }
    last = now;
    frame(t(), false);
  });
}

export const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
export const clamp01 = (v) => Math.min(1, Math.max(0, v));

// Interpolate a list of key poses by a (fractional) index.
export function keyed(keys, p) {
  const last = keys.length - 1;
  const i = Math.min(last - 1, Math.max(0, Math.floor(p)));
  const f = ease(clamp01(p - i));
  const a = keys[i], b = keys[Math.min(last, i + 1)];
  const out = {};
  for (const k of Object.keys(a)) out[k] = a[k].map((v, j) => v + (b[k][j] - v) * f);
  return out;
}
