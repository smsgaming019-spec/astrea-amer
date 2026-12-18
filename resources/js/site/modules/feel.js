// Feel: smooth wheel scrolling on desktop, magnetic primary buttons,
// switches that turn on when a bundle row is hovered.
import { animate } from 'motion';
import Lenis from 'lenis';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { reduced, finePointer, $$ } from './env.js';

gsap.registerPlugin(ScrollTrigger);

export function initSmooth() {
  if (reduced() || !finePointer()) return null;
  const lenis = new Lenis({ lerp: 0.11, wheelMultiplier: 0.95, anchors: { offset: -72 } });
  window.__lenis = lenis; // other modules (the demo tour) scroll through it
  lenis.on('scroll', ScrollTrigger.update);
  gsap.ticker.add((time) => lenis.raf(time * 1000));
  gsap.ticker.lagSmoothing(0);
  return lenis;
}

export function initMagnetic() {
  if (reduced() || !finePointer()) return;
  $$('[data-magnetic]').forEach((el) => {
    const s = { x: 0, y: 0 };
    let ctrl;
    const to = (x, y) => {
      ctrl?.stop();
      ctrl = animate(s, { x, y }, {
        type: 'spring', stiffness: 260, damping: 18, mass: 0.6,
        onUpdate: () => { el.style.translate = `${s.x.toFixed(2)}px ${s.y.toFixed(2)}px`; },
      });
    };
    el.addEventListener('pointermove', (e) => {
      const b = el.getBoundingClientRect();
      to((e.clientX - (b.left + b.width / 2)) * 0.22, (e.clientY - (b.top + b.height / 2)) * 0.32);
    });
    el.addEventListener('pointerleave', () => to(0, 0));
  });
}

export function initSwitches() {
  $$('a.plan').forEach((a) => {
    const sw = a.querySelector('[data-switch]');
    if (!sw) return;
    a.addEventListener('pointerenter', () => sw.classList.add('is-on'));
    a.addEventListener('pointerleave', () => sw.classList.remove('is-on'));
    a.addEventListener('focus', () => sw.classList.add('is-on'));
    a.addEventListener('blur', () => sw.classList.remove('is-on'));
  });
}
