// The home hero: the card is drawn as a blueprint, opens into its layers,
// gets its callouts, and then a phone comes down to tap it.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import { reduced, finePointer, $, $$ } from './env.js';

gsap.registerPlugin(SplitText, ScrollTrigger);

const COLLAPSED = { back: 0, inlay: 10, front: 20, phone: 600 };

export function initHero() {
  const svg = $('[data-iso-hero]');
  const h1 = $('.hero [data-split]');
  if (!svg || !h1) return null;
  const hero = svg.closest('.hero');
  const lv = Object.fromEntries($$('[data-lvl]', svg).map((g) => [g.dataset.lvl, g]));
  const Z = Object.fromEntries(Object.entries(lv).map(([k, g]) => [k, +g.dataset.z]));
  const dims = $('[data-dims]', svg);
  const calls = $$('[data-call]', svg);
  const waves = $$('[data-wave]', svg);
  const ping = $('[data-ping]', svg);
  const idle = $('[data-ph-idle]', svg);
  const page = $('[data-ph-page]', svg);
  const rows = $$('[data-ph-row]', svg);
  const chip = $('.art-chip rect', svg);
  const replay = $('[data-h-replay]');
  const enters = $$('.hero [data-enter]');
  const edges = (k) => $$('.pl__top, .pl__side', lv[k]);

  gsap.set(waves, { y: -Z.front, transformOrigin: '50% 50%' });
  if (reduced()) return null;

  /* --- starting state: a flat stack of outlines, nothing filled ------ */
  const split = SplitText.create(h1, { type: 'lines', mask: 'lines', linesClass: 'line' });
  gsap.set(split.lines, { yPercent: 110 });
  gsap.set(enters, { opacity: 0, y: 24 });
  gsap.set($$('.pl__top, .pl__side', svg), { strokeDasharray: 1, strokeDashoffset: 1, fillOpacity: 0 });
  gsap.set($$('.pl__art', svg), { opacity: 0 });
  gsap.set($('.dim__ext, .dim__t', dims), { opacity: 0 });
  gsap.set([...$$('.dim__line', dims), ...$$('.call__line', svg)], { strokeDasharray: 1, strokeDashoffset: 1 });
  gsap.set($$('.call__dot', svg), { scale: 0, transformOrigin: '50% 50%' });
  gsap.set(calls.flatMap((c) => $$('text', c)), { opacity: 0 });
  Object.entries(lv).forEach(([k, g]) => gsap.set(g, { y: -COLLAPSED[k] }));
  gsap.set(lv.phone, { opacity: 0 });
  gsap.set(page, { opacity: 0 });
  gsap.set(idle, { opacity: 1 });

  const order = ['back', 'inlay', 'front'];
  const tl = gsap.timeline({ paused: true, defaults: { ease: 'expo.out' } });
  tl.to(split.lines, { yPercent: 0, duration: 1.2, stagger: 0.08 }, 0.1)
    .to(enters, { opacity: 1, y: 0, duration: 1, stagger: 0.08 }, 0.45)
    .to(order.flatMap(edges), { strokeDashoffset: 0, duration: 1.1, ease: 'power2.inOut', stagger: 0.05 }, 0.2)
    .to(order.flatMap(edges), { fillOpacity: 1, duration: 0.7, ease: 'power1.out', stagger: 0.04 }, 1.0)
    .to(order.map((k) => $('.pl__art', lv[k])), { opacity: 1, duration: 0.7, ease: 'power1.out', stagger: 0.08 }, 1.15);
  order.forEach((k, i) => tl.to(lv[k], { y: -Z[k], duration: 1.3, ease: 'power4.inOut' }, 1.35 + i * 0.05));
  tl.to(lv.phone, { y: -Z.phone, opacity: 1, duration: 1.4, ease: 'expo.out' }, 1.6)
    .to(edges('phone'), { strokeDashoffset: 0, fillOpacity: 1, duration: 1, ease: 'power2.out', stagger: 0.04 }, 1.6)
    .to($('.pl__art', lv.phone), { opacity: 1, duration: 0.6 }, 1.9)
    .to($$('.dim__line', dims), { strokeDashoffset: 0, duration: 0.9, ease: 'power2.inOut', stagger: 0.1 }, 2.0)
    .to($$('.dim__ext, .dim__t', dims), { opacity: 1, duration: 0.6, ease: 'power1.out' }, 2.3);
  calls.forEach((c, i) => {
    const at = 2.25 + i * 0.12;
    tl.to($('.call__dot', c), { scale: 1, duration: 0.5, ease: 'back.out(3)' }, at)
      .to($('.call__line', c), { strokeDashoffset: 0, duration: 0.7, ease: 'power2.inOut' }, at + 0.05)
      .to($$('text', c), { opacity: 1, duration: 0.5, ease: 'power1.out', stagger: 0.06 }, at + 0.45);
  });

  /* --- the tap ------------------------------------------------------- */
  let running;
  const tap = () => {
    running?.kill();
    const t = gsap.timeline({ defaults: { ease: 'power3.inOut' } });
    t.set(page, { opacity: 0 })
      .set(idle, { opacity: 1 })
      .set(rows, { opacity: 0, y: 40 })
      .to(lv.phone, { y: -(Z.front + 36), duration: 0.85 }, 0)
      .addLabel('hit', 0.72)
      .fromTo(ping, { opacity: 1, scale: 0.2, transformOrigin: '50% 50%' }, { opacity: 0, scale: 3, duration: 0.8, ease: 'power2.out' }, 'hit')
      .fromTo(chip, { fill: '#f6dca6' }, { fill: '#c39956', duration: 0.9, ease: 'power1.out' }, 'hit');
    waves.forEach((w, i) => {
      t.fromTo(w, { opacity: 0, scale: 0.35, y: -Z.front },
        { keyframes: { opacity: [0, 1, 0] }, scale: 1.25, y: -Z.front - 26, duration: 0.9, ease: 'power2.out' }, `hit+=${i * 0.14}`);
    });
    t.to(idle, { opacity: 0, duration: 0.25, ease: 'none' }, 'hit+=0.2')
      .to(page, { opacity: 1, duration: 0.35, ease: 'power1.out' }, 'hit+=0.3')
      .to(rows, { opacity: 1, y: 0, duration: 0.7, ease: 'expo.out', stagger: 0.07 }, 'hit+=0.4')
      .to(lv.phone, { y: -Z.phone + 20, duration: 1.4, ease: 'expo.out' }, 'hit+=0.35');
    running = t;
    return t;
  };

  tl.add(() => {
    tap();
    split.revert();
    if (replay) replay.hidden = false;
  }, 3.0);
  replay?.addEventListener('click', tap);

  /* --- depth: plates drift with the pointer, the stage on scroll ----- */
  if (finePointer()) {
    const depth = { back: 0.25, inlay: 0.45, front: 0.65, phone: 1 };
    const qx = Object.fromEntries(Object.keys(lv).map((k) => [k, gsap.quickTo(lv[k], 'x', { duration: 1.2, ease: 'power3.out' })]));
    const qc = calls.map((c) => [c.dataset.call, gsap.quickTo(c, 'x', { duration: 1.2, ease: 'power3.out' })]);
    hero.addEventListener('pointermove', (e) => {
      const r = hero.getBoundingClientRect();
      const nx = (e.clientX - r.left) / r.width - 0.5;
      Object.keys(qx).forEach((k) => qx[k](nx * 28 * depth[k]));
      qc.forEach(([k, q]) => q(nx * 28 * depth[k]));
    });
  }
  gsap.to('[data-hero-stage]', {
    y: 90, ease: 'none',
    scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: 0.4 },
  });

  return () => tl.play();
}
