// The story of one tap: a pinned stage, scrubbed by the scroll.
// Without JavaScript, or with reduced motion, the four chapters are a plain list.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { reduced, $, $$ } from './env.js';

gsap.registerPlugin(ScrollTrigger);

export function initStory() {
  const sec = $('[data-story]');
  if (!sec || reduced()) return;
  const pin = $('[data-story-pin]', sec);
  const stage = $('[data-story-stage]', sec);
  const chapters = $$('[data-chapter]', sec);
  const dots = $$('.story__dots i', sec);
  const rail = $('[data-story-rail]', sec);

  const card = $('[data-s-card]', stage);
  const notes = $('[data-s-notes]', stage);
  const waves = $$('[data-s-waves] path', stage);
  const phone = $('[data-s-phone]', stage);
  const idle = $('[data-idle]', phone);
  const banner = $('[data-banner]', phone);
  const page = $('[data-page]', phone);
  const rows = $$('[data-row]', page);
  const loyalty = $('[data-loyalty]', phone);
  const panel = $('[data-s-panel]', stage);
  const destA = $('[data-s-dest-a]', stage);
  const destB = $('[data-s-dest-b]', stage);
  const bars = $$('[data-s-bar]', stage);

  sec.classList.add('is-live');

  let current = -1;
  const setChapter = (i) => {
    if (i === current) return;
    current = i;
    chapters.forEach((c, n) => {
      c.classList.toggle('is-on', n === i);
      c.setAttribute('aria-hidden', n === i ? 'false' : 'true');
    });
    dots.forEach((d, n) => d.classList.toggle('is-on', n === i));
    gsap.fromTo(chapters[i], { y: 14, opacity: 0 }, { y: 0, opacity: 1, duration: 0.5, ease: 'power3.out', overwrite: true });
  };

  gsap.set(phone, { x: 600, y: 90, opacity: 0 });
  gsap.set(notes.querySelectorAll('.sc-dim'), { strokeDasharray: (i, el) => el.getTotalLength(), strokeDashoffset: (i, el) => el.getTotalLength() });

  const tl = gsap.timeline({ defaults: { ease: 'power2.inOut', duration: 1 } });
  // 01 the card: annotations draw in, then step back
  tl.to(notes.querySelectorAll('.sc-dim'), { strokeDashoffset: 0, duration: 0.6, stagger: 0.08 }, 0)
    .from(notes.querySelectorAll('text, circle'), { opacity: 0, duration: 0.3, stagger: 0.05 }, 0.2)
    .to(notes, { opacity: 0, duration: 0.3 }, 0.85)
  // 02 the tap
    .to(card, { scale: 0.8, x: -70, y: 60, transformOrigin: '0% 50%' }, 1)
    .to(phone, { x: 380, y: 90, opacity: 1 }, 1)
    .to(waves, { opacity: 1, duration: 0.12, stagger: 0.06, repeat: 3, yoyo: true, ease: 'sine.inOut' }, 1.55)
    .to(idle, { opacity: 0, duration: 0.15 }, 1.75)
    .to(banner, { opacity: 1, duration: 0.2 }, 1.8)
  // 03 the page opens
    .to(waves, { opacity: 0, duration: 0.2 }, 2)
    .to(card, { opacity: 0.12, y: 120 }, 2)
    .to(phone, { x: 202, y: 80 }, 2)
    .to(banner, { opacity: 0, duration: 0.2 }, 2.2)
    .to(page, { opacity: 1, duration: 0.3 }, 2.3)
    .from(rows, { opacity: 0, y: 12, duration: 0.25, stagger: 0.08 }, 2.4)
  // 04 you stay in control
    .to(card, { opacity: 0, duration: 0.3 }, 3)
    .to(phone, { x: 40 }, 3)
    .fromTo(panel, { opacity: 0, x: 30 }, { opacity: 1, x: 0, duration: 0.6 }, 3.15)
    .to(bars, { attr: { d: (i, el) => `M470 ${el.getAttribute('d').match(/M470 (\d+)/)[1]}h${el.dataset.sBar}` }, duration: 0.4, stagger: 0.1 }, 3.4)
    .to(destA, { opacity: 0, duration: 0.15 }, 3.6)
    .to(destB, { opacity: 1, duration: 0.15 }, 3.68)
    .to(page, { opacity: 0, duration: 0.2 }, 3.62)
    .to(loyalty, { opacity: 1, duration: 0.2 }, 3.66)
    .to({}, { duration: 0.3 }, 3.7);

  ScrollTrigger.create({
    trigger: pin,
    start: 'top top',
    end: () => `+=${innerHeight * 3.2}`,
    pin: true,
    scrub: 0.6,
    animation: tl,
    invalidateOnRefresh: true,
    onUpdate: (self) => {
      const p = self.progress;
      setChapter(Math.min(3, Math.floor(p * 4.0001 - (p > 0.999 ? 1 : 0))));
      if (rail) rail.style.transform = `scaleY(${p})`;
    },
  });
  setChapter(0);
}
