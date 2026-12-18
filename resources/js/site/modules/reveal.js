// Section headings rise line by line, once, as they reach the reader.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { SplitText } from 'gsap/SplitText';
import { reduced } from './env.js';

gsap.registerPlugin(ScrollTrigger, SplitText);

export function initReveal() {
  if (reduced()) return;
  const heads = [...document.querySelectorAll('main section h2')]
    .filter((h) => !h.closest('.hero, [data-story], .page-hero') && !h.hasAttribute('data-words') && !h.classList.contains('sr-only'));
  heads.forEach((h) => {
    const split = SplitText.create(h, { type: 'lines', mask: 'lines' });
    gsap.set(split.lines, { yPercent: 105 });
    ScrollTrigger.create({
      trigger: h,
      start: 'top 88%',
      once: true,
      onEnter: () => gsap.to(split.lines, {
        yPercent: 0, duration: 1.1, ease: 'expo.out', stagger: 0.08,
        onComplete: () => split.revert(),
      }),
    });
  });
}
