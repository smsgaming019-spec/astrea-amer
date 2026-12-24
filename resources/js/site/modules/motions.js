// Small animated drawings ([data-mo]): they play only while on screen, and one
// button per section stops them. With reduced motion the finished drawing shows.
import { reduced, $$ } from './env.js';
import { t } from './strings.js';

const LOOP = 7000;
const EASE = 'cubic-bezier(.22, 1, .36, 1)';

// Each part enters at its own moment (--i, in 0.6 s beats); all leave together at the end of the loop.
const FROM = { pop: { opacity: 0, translate: '0 8px' }, fall: { opacity: 0, translate: '0 -34px' }, grow: { opacity: 1, transform: 'scaleX(0)' } };
const REST = { pop: { opacity: 1, translate: '0 0' }, fall: { opacity: 1, translate: '0 0' }, grow: { opacity: 1, transform: 'scaleX(1)' } };
function parts(svg, delay) {
  $$('.mo-pop, .mo-grow', svg).forEach((el) => {
    const kind = ['grow', 'fall'].find((k) => el.classList.contains('mo-' + k)) || 'pop';
    const at = Math.min(0.6, (Number(el.style.getPropertyValue('--i')) * 600) / LOOP);
    el.animate([
      { ...FROM[kind], offset: 0 },
      { ...FROM[kind], offset: at, easing: EASE },
      { ...REST[kind], offset: at + 0.1 },
      { ...REST[kind], offset: 0.9 },
      { ...REST[kind], opacity: 0, offset: 0.96 },
      { ...REST[kind], opacity: 0, offset: 1 },
    ], { duration: LOOP, iterations: Infinity, delay, fill: 'both' });
  });
}

export function initMotions() {
  const all = $$('[data-mo]');
  if (!all.length || reduced()) return;
  const seen = new Map();
  const run = (svg) => {
    const on = seen.get(svg) && !svg.closest('.is-still');
    svg.getAnimations({ subtree: true }).forEach((a) => (on ? a.play() : a.pause()));
  };
  const io = new IntersectionObserver((entries) => entries.forEach((e) => {
    seen.set(e.target, e.isIntersecting);
    run(e.target);
  }), { rootMargin: '0px 0px -8% 0px' });
  all.forEach((el) => {
    // Neighbours start a moment apart, so the row reads one drawing after another.
    const group = el.closest('[data-mo-group]');
    const turn = group ? $$('[data-mo]', group).indexOf(el) % 3 : 0;
    el.style.setProperty('--g', turn);
    el.classList.add('is-live');
    parts(el, turn * 350);
    run(el);
    io.observe(el);
  });
  $$('[data-mo-pause]').forEach((btn) => {
    btn.hidden = false;
    btn.addEventListener('click', () => {
      const group = btn.closest('[data-mo-group]');
      const off = group.classList.toggle('is-still');
      $$('[data-mo]', group).forEach(run);
      btn.setAttribute('aria-pressed', String(off));
      btn.querySelector('span').textContent = t(off ? 'play' : 'pause');
    });
  });
}
