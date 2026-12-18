// Lottie, loaded only when an animation scrolls near. The static SVG inside
// each container is the fallback: no JavaScript, reduced motion, or a failed load.
import { reduced, $$ } from './env.js';

let player;
const load = () => (player ??= import('lottie-web/build/player/lottie_light').then((m) => m.default || m));

export function initLottie() {
  const els = $$('[data-lottie]');
  if (!els.length || reduced()) return;
  const io = new IntersectionObserver((entries) => {
    entries.forEach(async (en) => {
      const el = en.target;
      if (el._anim) {
        if (el.hasAttribute('data-lottie-loop')) en.isIntersecting ? el._anim.play() : el._anim.pause();
        return;
      }
      if (!en.isIntersecting) return;
      try {
        const lottie = await load();
        const once = el.hasAttribute('data-lottie-once');
        const anim = lottie.loadAnimation({
          container: el,
          renderer: 'svg',
          // the small tap glyph pulses three times, then rests
          loop: once ? false : 3,
          autoplay: true,
          path: el.dataset.lottie,
          rendererSettings: { preserveAspectRatio: 'xMidYMid meet', progressiveLoad: true },
        });
        anim.addEventListener('DOMLoaded', () => {
          const svgs = el.querySelectorAll(':scope > svg');
          if (svgs.length > 1) svgs[0].remove();
        });
        el._anim = anim;
        if (once) io.unobserve(el);
      } catch (e) { /* keep the static drawing */ }
    });
  }, { rootMargin: '0px 0px -12% 0px' });
  els.forEach((el) => io.observe(el));
}
