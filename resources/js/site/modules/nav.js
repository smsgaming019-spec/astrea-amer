// Header: brand left, Sign in and Menu right. The menu is a full-page
// index of the site: a plain white panel lowers from the top and each page
// name rises out of its own line.
import { t } from './strings.js';
import { gsap } from 'gsap';
import { reduced } from './env.js';

export function initNav() {
  const nav = document.querySelector('[data-nav]');
  if (!nav) return;
  const menu = document.querySelector('[data-menu]');
  const toggle = nav.querySelector('[data-menu-toggle]');
  const label = nav.querySelector('[data-menu-label]');
  const meta = document.querySelector('meta[name="theme-color"]');

  /* Tone: read the section under the bar */
  const sections = [...document.querySelectorAll('[data-theme]')];
  let io;
  const watch = () => {
    io?.disconnect();
    const h = window.innerHeight;
    io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        const tone = en.target.dataset.theme === 'dark' ? 'dark' : 'light';
        nav.dataset.tone = tone;
        if (!nav.classList.contains('is-open')) meta?.setAttribute('content', tone === 'dark' ? '#141213' : '#ffffff');
      });
    }, { rootMargin: `-41px 0px -${h - 42}px 0px` });
    sections.forEach((s) => io.observe(s));
  };
  watch();
  let rt;
  addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(watch, 150); });

  /* Hide on the way down, return on the way up */
  let last = scrollY;
  let ticking = false;
  addEventListener('scroll', () => {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
      const y = scrollY;
      if (!nav.classList.contains('is-open') && !nav.contains(document.activeElement)) {
        if (y > last + 4 && y > 200) nav.classList.add('is-hidden');
        else if (y < last - 4 || y < 200) nav.classList.remove('is-hidden');
      }
      last = y;
      ticking = false;
    });
  }, { passive: true });
  nav.addEventListener('focusin', () => nav.classList.remove('is-hidden'));

  if (!toggle || !menu) return;
  const bg = menu.querySelector('[data-menu-bg]');
  const names = menu.querySelectorAll('.menu__name');
  const foot = menu.querySelector('.menu__foot');
  const links = [...menu.querySelectorAll('.menu__list a')];
  const current = links.find((a) => a.getAttribute('aria-current') === 'page');
  let tl;
  let previousTone = '#ffffff';

  const setOpen = (on) => {
    toggle.setAttribute('aria-expanded', String(on));
    if (on) toggle.setAttribute('aria-label', t('nav.closeMenu')); else toggle.removeAttribute('aria-label');
    if (label) label.textContent = on ? t('nav.close') : t('nav.menu');
  };

  const open = () => {
    setOpen(true);
    previousTone = meta?.getAttribute('content') || previousTone;
    meta?.setAttribute('content', '#ffffff');
    menu.hidden = false;
    nav.classList.add('is-open');
    document.documentElement.style.overflow = 'hidden';
    tl?.kill();
    if (!reduced()) {
      tl = gsap.timeline({ defaults: { ease: 'expo.out' } })
        .fromTo(bg, { clipPath: 'inset(0% 0% 100% 0%)' }, { clipPath: 'inset(0% 0% 0% 0%)', duration: 0.75, ease: 'power4.inOut' }, 0)
        .fromTo(names, { yPercent: 110 }, { yPercent: 0, duration: 1.1, stagger: 0.05 }, 0.3)
        .fromTo(foot, { opacity: 0, y: 16 }, { opacity: 1, y: 0, duration: 0.8 }, 0.6);
    }
    (current || links[0])?.focus({ preventScroll: true });
  };

  const close = (focusBack = true) => {
    setOpen(false);
    meta?.setAttribute('content', previousTone);
    const done = () => {
      menu.hidden = true;
      nav.classList.remove('is-open');
      document.documentElement.style.overflow = '';
      gsap.set([bg, names, foot], { clearProps: 'all' });
    };
    tl?.kill();
    if (reduced()) done();
    else {
      tl = gsap.timeline({ onComplete: done })
        .to(foot, { opacity: 0, duration: 0.2, ease: 'power1.out' }, 0)
        .to(names, { yPercent: -110, duration: 0.45, stagger: 0.02, ease: 'power3.in' }, 0)
        .to(bg, { clipPath: 'inset(0% 0% 0% 0%)', duration: 0 }, 0)
        .to(bg, { clipPath: 'inset(100% 0% 0% 0%)', duration: 0.6, ease: 'power4.inOut' }, 0.25);
    }
    if (focusBack) toggle.focus();
  };

  toggle.addEventListener('click', () => (toggle.getAttribute('aria-expanded') === 'true' ? close() : open()));
  menu.addEventListener('click', (e) => { if (e.target.closest('a')) close(false); });
  document.addEventListener('keydown', (e) => {
    if (menu.hidden) return;
    if (e.key === 'Escape') { close(); return; }
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      const i = links.indexOf(document.activeElement);
      if (i < 0) return;
      e.preventDefault();
      links[(i + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length].focus();
    }
    if (e.key === 'Tab') {
      const f = [toggle, ...menu.querySelectorAll('a, button')];
      const i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
    }
  });
}
