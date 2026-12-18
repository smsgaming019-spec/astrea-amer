// Small scroll moments: the statement lights word by word, and the counting
// diagram sends requests through ASTREA (only while it is on screen).
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { reduced, $, $$ } from './env.js';
import { t } from './strings.js';

gsap.registerPlugin(ScrollTrigger);

/* ---------------- Statement --------------------------------------- */
export function initStatement() {
  const el = $('[data-words]');
  if (!el || reduced()) return;
  let st;
  const build = () => {
    st?.kill();
    const text = el.textContent.trim();
    const words = text.split(/\s+/);
    // the last sentence turns gold when lit
    const cut = text.lastIndexOf('.', text.length - 2);
    let pos = 0;
    el.innerHTML = words.map((w) => {
      const start = text.indexOf(w, pos);
      pos = start + w.length;
      const gold = cut > -1 && start > cut;
      return `<span class="w${gold ? ' w--late' : ''}">${w}</span>`;
    }).join(' ');
    const spans = $$('.w', el);
    // Lit colours come from the section's theme, so light and dark both work.
    const cs = getComputedStyle(el);
    const lit = cs.getPropertyValue('--fg').trim() || '#141213';
    const late = cs.getPropertyValue('--accent').trim() || '#8a6a32';
    const tl = gsap.timeline();
    spans.forEach((s, i) => {
      tl.to(s, { color: s.classList.contains('w--late') ? late : lit, duration: 1, ease: 'none' }, i * 0.55);
    });
    st = ScrollTrigger.create({ trigger: el, start: 'top 78%', end: 'bottom 42%', scrub: 0.4, animation: tl });
  };
  build();
}

/* ---------------- Counting diagram -------------------------------- */
export function initFlow() {
  const svg = $('[data-flow]');
  if (!svg) return;
  const paths = $$('.flow__path', svg);
  const layer = $('[data-flow-dots]', svg);
  const btn = $('[data-flow-pause]');
  const NS = 'http://www.w3.org/2000/svg';
  const routes = [
    { chain: [paths[0], paths[4]], ok: true },
    { chain: [paths[1], paths[5]], ok: true },
    { chain: [paths[2]], ok: false },
    { chain: [paths[3]], ok: false },
  ];
  routes.forEach((r) => { r.len = r.chain.reduce((a, p) => a + p.getTotalLength(), 0); });

  const point = (r, d) => {
    for (const p of r.chain) {
      const l = p.getTotalLength();
      if (d <= l) return p.getPointAtLength(d);
      d -= l;
    }
    const last = r.chain[r.chain.length - 1];
    return last.getPointAtLength(last.getTotalLength());
  };

  const dots = [];
  routes.forEach((r, ri) => {
    for (let k = 0; k < 3; k++) {
      const c = document.createElementNS(NS, 'circle');
      c.setAttribute('r', r.ok ? 4 : 3.5);
      c.setAttribute('class', r.ok ? 'flow__dot' : 'flow__dot flow__dot--no');
      layer.appendChild(c);
      dots.push({ c, r, off: k / 3 + ri * 0.13 });
    }
  });

  const draw = (time) => {
    dots.forEach((d) => {
      const speed = d.r.ok ? 0.18 : 0.26;
      const p = (time * speed / 1000 + d.off) % 1;
      const at = point(d.r, p * d.r.len);
      d.c.setAttribute('cx', at.x.toFixed(1));
      d.c.setAttribute('cy', at.y.toFixed(1));
      // refused requests fade as they reach the gate
      d.c.setAttribute('opacity', d.r.ok ? 1 : (1 - Math.max(0, (p - 0.75) / 0.25)).toFixed(2));
    });
  };

  if (reduced()) { draw(1800); btn?.remove(); return; }

  let raf = 0;
  let paused = false;
  let visible = false;
  let t0 = performance.now();
  let acc = 0;
  const loop = (now) => { draw(acc + (now - t0)); raf = requestAnimationFrame(loop); };
  const start = () => { if (raf || paused || !visible) return; t0 = performance.now(); raf = requestAnimationFrame(loop); };
  const stop = () => { if (!raf) return; cancelAnimationFrame(raf); raf = 0; acc += performance.now() - t0; };

  draw(0);
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; visible ? start() : stop(); }).observe(svg);
  btn?.addEventListener('click', () => {
    paused = !paused;
    btn.setAttribute('aria-pressed', String(paused));
    btn.querySelector('span').textContent = t(paused ? 'play' : 'pause');
    paused ? stop() : start();
  });
}
