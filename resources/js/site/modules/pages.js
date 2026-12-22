// Inner pages: one entrance per page hero, plus each page's own moment.
import { t } from './strings.js';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { animate } from 'motion';
import { reduced, $, $$ } from './env.js';

gsap.registerPlugin(ScrollTrigger);

function enter() {
  const els = $$('.page-hero [data-enter], .nf [data-enter]');
  if (!els.length || reduced()) return;
  gsap.from(els, { y: 22, opacity: 0, duration: 1.1, stagger: 0.08, ease: 'expo.out', delay: 0.05 });
}

/* Segmented control thumb that slides to the chosen button */
function thumb(seg) {
  const th = $('.seg__thumb', seg);
  if (!th) return () => {};
  const move = (instant) => {
    const on = $('[aria-pressed="true"], [aria-selected="true"]', seg);
    if (!on) return;
    const s = seg.getBoundingClientRect();
    const b = on.getBoundingClientRect();
    const to = { x: b.left - s.left, width: b.width };
    if (instant || reduced()) animate(th, to, { duration: 0 });
    else animate(th, to, { type: 'spring', stiffness: 420, damping: 36 });
  };
  move(true);
  addEventListener('resize', () => move(true));
  document.fonts?.ready.then(() => move(true));
  return move;
}

/* Accessible tabs (arrow keys, Home, End) */
export function initTabs(list) {
  if (!list) return;
  const tabs = $$('[role="tab"]', list);
  const move = thumb(list);
  const select = (tab, focus) => {
    tabs.forEach((t) => {
      const on = t === tab;
      t.setAttribute('aria-selected', String(on));
      t.tabIndex = on ? 0 : -1;
      document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
    });
    if (focus) tab.focus();
    move();
    history.replaceState(null, '', `#${tab.getAttribute('aria-controls')}`);
  };
  tabs.forEach((tab, i) => {
    tab.addEventListener('click', () => select(tab));
    tab.addEventListener('keydown', (e) => {
      const rtl = document.documentElement.dir === 'rtl';
      let n = null;
      if (e.key === (rtl ? 'ArrowLeft' : 'ArrowRight')) n = (i + 1) % tabs.length;
      if (e.key === (rtl ? 'ArrowRight' : 'ArrowLeft')) n = (i - 1 + tabs.length) % tabs.length;
      if (e.key === 'Home') n = 0;
      if (e.key === 'End') n = tabs.length - 1;
      if (n !== null) { e.preventDefault(); select(tabs[n], true); }
    });
  });
  const fromHash = tabs.find((t) => `#${t.getAttribute('aria-controls')}` === location.hash);
  if (fromHash) select(fromHash);
}

/* ---------------- Products ----------------------------------------- */
export function initProducts() {
  enter();
  // exploded view: outlines draw, fill, then the layers part with callouts
  const ex = $('[data-iso-card]');
  if (ex && !reduced()) {
    const lv = $$('[data-lvl]', ex);
    const edges = $$('.pl__top, .pl__side', ex);
    gsap.set(edges, { strokeDasharray: 1, strokeDashoffset: 1, fillOpacity: 0 });
    gsap.set($$('.pl__art', ex), { opacity: 0 });
    gsap.set($$('.dim__line, .call__line', ex), { strokeDasharray: 1, strokeDashoffset: 1 });
    gsap.set($$('.dim__ext, .dim__t, .call text', ex), { opacity: 0 });
    gsap.set($$('.call__dot', ex), { scale: 0, transformOrigin: '50% 50%' });
    lv.forEach((g, i) => gsap.set(g, { y: -i * 12 }));
    gsap.timeline({ delay: 0.25 })
      .to(edges, { strokeDashoffset: 0, duration: 1, ease: 'power2.inOut', stagger: 0.05 })
      .to(edges, { fillOpacity: 1, duration: 0.6, ease: 'power1.out', stagger: 0.04 }, 0.8)
      .to($$('.pl__art', ex), { opacity: 1, duration: 0.6, stagger: 0.08 }, 0.9)
      .to(lv, { y: (i, el) => -+el.dataset.z, duration: 1.3, ease: 'power4.inOut', stagger: 0.05 }, 1.1)
      .to($$('.dim__line', ex), { strokeDashoffset: 0, duration: 0.8, ease: 'power2.inOut' }, 1.8)
      .to($$('.dim__ext, .dim__t', ex), { opacity: 1, duration: 0.5 }, 2.1)
      .to($$('.call__dot', ex), { scale: 1, duration: 0.5, ease: 'back.out(3)', stagger: 0.12 }, 2.0)
      .to($$('.call__line', ex), { strokeDashoffset: 0, duration: 0.7, ease: 'power2.inOut', stagger: 0.12 }, 2.05)
      .to($$('.call text', ex), { opacity: 1, duration: 0.5, stagger: 0.05 }, 2.4);
  }
  initStandLogo();
  // viewer
  const viewer = $('[data-viewer]');
  if (!viewer) return;
  const seg = $('[data-seg]', viewer);
  const move = thumb(seg);
  const picks = $$('[data-pick]', seg);
  let dirX = 0; // set by a swipe, so the new item slides in from that side
  picks.forEach((b) => b.addEventListener('click', () => {
    const id = b.dataset.pick;
    picks.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
    move();
    $$('[data-copy]', viewer).forEach((c) => { c.hidden = c.dataset.copy !== id; });
    const next = $(`[data-item="${id}"]`, viewer);
    $$('[data-item]', viewer).forEach((it) => { if (it !== next) it.hidden = true; });
    next.hidden = false;
    if (!reduced()) {
      const from = dirX ? { x: [dirX * 60, 0], y: [0, 0] } : { y: [24, 0] };
      animate(next, { opacity: [0, 1], scale: [0.97, 1], ...from }, { type: 'spring', stiffness: 220, damping: 24 });
    }
    dirX = 0;
  }));

  // Swipe the picture left or right (finger or mouse) to go to the next or
  // previous object; the switch below follows. The 3D stand keeps its own
  // drag (to turn it), so swipes that start on it are left alone.
  const stage = $('.viewer__stage', viewer);
  const rtl = document.documentElement.dir === 'rtl';
  const go = (step) => {
    const i = picks.findIndex((b) => b.getAttribute('aria-pressed') === 'true');
    const n = picks[i + step];
    if (!n) return;
    dirX = step * (rtl ? -1 : 1);
    n.click();
  };
  let start = null;
  stage?.addEventListener('pointerdown', (e) => {
    start = e.target.closest('.st3d__canvas') ? null : { x: e.clientX, y: e.clientY };
  });
  stage?.addEventListener('pointerup', (e) => {
    if (!start) return;
    const dx = e.clientX - start.x, dy = e.clientY - start.y;
    start = null;
    if (Math.abs(dx) < 40 || Math.abs(dx) < Math.abs(dy) * 1.4) return;
    // Swiping toward the reading start shows the next object.
    go((dx < 0) !== rtl ? 1 : -1);
  });
  stage?.addEventListener('pointercancel', () => { start = null; });
  // Arrow keys on the switch move between the three objects too.
  seg.addEventListener('keydown', (e) => {
    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
    e.preventDefault();
    go((e.key === 'ArrowRight') !== rtl ? 1 : -1);
    $('[aria-pressed="true"]', seg)?.focus();
  });
}

/* ---------------- How it works -------------------------------------- */
export function initHow() {
  enter();
  // the route: a red dot travels card -> address -> page, then the page changes
  const route = $('[data-route]');
  if (route && !reduced()) {
    const dot = $('[data-route-dot]', route);
    const lines = $$('[data-route-line]', route);
    const pts = [];
    lines.forEach((l) => { const n = l.getTotalLength(); for (let i = 0; i <= 40; i++) pts.push(l.getPointAtLength((i / 40) * n)); });
    const o = { p: 0 };
    gsap.to(o, {
      p: pts.length - 1, duration: 2.4, delay: 0.6, ease: 'power2.inOut',
      onUpdate: () => { const q = pts[Math.round(o.p)]; dot.setAttribute('cx', q.x); dot.setAttribute('cy', q.y); },
    });
  }
  // steps: each top rule draws when it reaches the screen
  const steps = $$('.step');
  if (steps.length && !reduced()) {
    ScrollTrigger.batch(steps, { start: 'top 85%', once: true, onEnter: (b) => b.forEach((s, i) => setTimeout(() => s.classList.add('is-in'), i * 120)) });
  } else steps.forEach((s) => s.classList.add('is-in'));
  // the half-second scale fills once
  const bar = $('[data-halfsec-bar]');
  if (bar && !reduced()) gsap.from(bar, { scaleX: 0, duration: 1.6, ease: 'power2.inOut', scrollTrigger: { trigger: bar, start: 'top 80%', once: true } });
  $$('[data-mem]').forEach((m) => {
    if (!reduced()) gsap.from(m, { scaleX: 0, duration: 1.2, ease: 'expo.out', scrollTrigger: { trigger: m, start: 'top 85%', once: true } });
  });
}

/* ---------------- Bundles ------------------------------------------- */
export function initBundles() {
  enter();
  const rows = $$('[data-demo-switch] .switch');
  if (!rows.length || reduced()) return;
  // the bundles switch on one at a time, then rest
  rows.slice(1).forEach((sw, i) => setTimeout(() => sw.classList.add('is-on'), 1200 + i * 500));
}

/* ---------------- About --------------------------------------------- */
export function initAbout() {
  enter();
  const art = $('[data-markart]');
  if (!art || reduced()) return;
  const guides = $$('[data-guide]', art);
  guides.forEach((g) => { const n = g.getTotalLength(); gsap.set(g, { strokeDasharray: n, strokeDashoffset: n }); });
  gsap.timeline({ scrollTrigger: { trigger: art, start: 'top 75%', once: true } })
    .from($('[data-mark-wrap]', art), { opacity: 0, duration: 0.9, ease: 'power2.out' })
    .to(guides, { strokeDashoffset: 0, duration: 1, stagger: 0.15, ease: 'power2.inOut' }, 0.3)
    .from($$('[data-guide-label]', art), { opacity: 0, y: 6, stagger: 0.1, duration: 0.5 }, 0.9);
}

/* ---------------- FAQ ----------------------------------------------- */
export function initFaq() {
  enter();
  $$('details.disc').forEach((d) => {
    const s = $('summary', d);
    const body = $('.disc__body', d);
    s.addEventListener('click', (e) => {
      if (reduced()) return;
      e.preventDefault();
      if (d.open) {
        animate(body, { height: [body.offsetHeight, 0], opacity: [1, 0] }, { duration: 0.35, ease: [0.22, 1, 0.36, 1] })
          .then(() => { d.open = false; body.style.height = ''; body.style.opacity = ''; });
      } else {
        d.open = true;
        const h = body.offsetHeight;
        animate(body, { height: [0, h], opacity: [0, 1] }, { duration: 0.45, ease: [0.22, 1, 0.36, 1] })
          .then(() => { body.style.height = ''; });
      }
    });
  });
}

export function initGeneric() { enter(); }

/* A logo chosen from this device is printed on the stand's panel. The file
   is read locally with an object URL and never leaves the browser. */
function initStandLogo() {
  const input = $('[data-logo-input]');
  const img = $('[data-logo-img]');
  const empty = $('[data-logo-empty]');
  const clear = $('[data-logo-clear]');
  const note = $('[data-logo-note]');
  const art = $('[data-stand-art]');
  if (!input || !img) return;
  // The model turns a little with the pointer, within a few degrees.
  const obj = art?.querySelector('[data-st3]');
  if (obj && !reduced() && matchMedia('(hover: hover) and (pointer: fine)').matches) {
    art.addEventListener('pointermove', (e) => {
      const r = art.getBoundingClientRect();
      const nx = (e.clientX - r.left) / r.width - 0.5;
      const ny = (e.clientY - r.top) / r.height - 0.5;
      obj.style.setProperty('--ry', `${-24 + nx * 16}deg`);
      obj.style.setProperty('--rx', `${-14 - ny * 8}deg`);
    });
    art.addEventListener('pointerleave', () => { obj.style.removeProperty('--ry'); obj.style.removeProperty('--rx'); });
  }
  const hint = note?.textContent || '';
  let url = '';
  // The real 3D model loads the first time the stand is shown.
  let model;
  const load = () => (model ??= import('./stand3d.js').then((m) => {
    const api = m.mountStand(art);
    if (api && url) api.setLogo(url);
    return api;
  }).catch(() => null));
  const tab = $('[data-pick="stand"]');
  tab?.addEventListener('pointerenter', load, { once: true });
  tab?.addEventListener('click', load);
  if (art && !art.closest('[hidden]')) load();
  const show = (on) => {
    img.hidden = !on;
    if (empty) empty.hidden = on;
    if (clear) clear.hidden = !on;
  };
  input.addEventListener('change', () => {
    const file = input.files?.[0];
    if (!file) return;
    if (!/^image\/(png|jpeg|svg\+xml|webp)$/.test(file.type)) {
      if (note) note.textContent = t('logo.badType');
      input.value = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      if (note) note.textContent = t('logo.tooBig');
      input.value = '';
      return;
    }
    if (url) URL.revokeObjectURL(url);
    url = URL.createObjectURL(file);
    img.onload = () => img.classList.toggle('is-fill', Math.abs(img.naturalWidth / img.naturalHeight / (10 / 14) - 1) < 0.12);
    img.src = url;
    model?.then((m) => m?.setLogo(url));
    show(true);
    art?.setAttribute('aria-label', t('logo.withLogo'));
    if (note) note.textContent = t('logo.onStand') + ' ' + hint;
    if (!reduced()) gsap.fromTo(img, { opacity: 0, scale: 0.92, transformOrigin: '50% 50%' }, { opacity: 1, scale: 1, duration: 0.6, ease: 'expo.out' });
  });
  clear?.addEventListener('click', () => {
    if (url) URL.revokeObjectURL(url);
    url = '';
    img.removeAttribute('src');
    model?.then((m) => m?.setLogo(null));
    input.value = '';
    show(false);
    art?.setAttribute('aria-label', t('logo.stand'));
    if (note) note.textContent = hint;
    input.focus();
  });
}
