/**
 * Public page extras (loaded only when there are offers or a live event):
 * - event countdown, ticking every second; the banner disappears when the event ends;
 * - offers slider: swipe is native scroll-snap; this adds dots and a calm auto-advance
 *   that pauses on touch, hover, focus or a hidden tab, and is off with reduced motion.
 */
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

document.querySelectorAll('[data-ends]').forEach((banner) => {
    const out = banner.querySelector('[data-countdown]');
    const ends = Date.parse(banner.dataset.ends);
    const days = out?.dataset.daysLabel || 'd';
    const pad = (n) => String(n).padStart(2, '0');
    const tick = () => {
        const left = Math.max(0, Math.floor((ends - Date.now()) / 1000));
        if (left === 0) {
            banner.classList.add('is-over');
            clearInterval(timer);
            return;
        }
        const d = Math.floor(left / 86400);
        const clock = `${pad(Math.floor((left % 86400) / 3600))}:${pad(Math.floor((left % 3600) / 60))}:${pad(left % 60)}`;
        if (out) out.textContent = d > 0 ? `${d}${days} ${clock}` : clock;
    };
    const timer = setInterval(tick, 1000);
    tick();
});

// Offers that were really on screen, once each per page view: sent as a plain counter, nothing about the visitor.
document.querySelectorAll('[data-shown-url]').forEach((track) => {
    if (!('IntersectionObserver' in window) || !navigator.sendBeacon) return;
    const seen = new Set();
    const waiting = new Set();
    const send = () => {
        if (!waiting.size) return;
        navigator.sendBeacon(track.dataset.shownUrl, new URLSearchParams({ ids: [...waiting].join(',') }));
        waiting.clear();
    };
    const io = new IntersectionObserver((entries) => entries.forEach((e) => {
        const id = e.target.dataset.offer;
        if (!e.isIntersecting || seen.has(id)) return;
        seen.add(id);
        waiting.add(id);
        setTimeout(send, 1000);
    }), { threshold: 0.6 });
    track.querySelectorAll('[data-offer]').forEach((el) => io.observe(el));
    document.addEventListener('visibilitychange', () => { if (document.hidden) send(); });
});

document.querySelectorAll('[data-slider]').forEach((track) => {
    const slides = [...track.children];
    const dots = [...(track.parentElement.querySelectorAll('[data-dot]') ?? [])];
    if (slides.length < 2) return;
    const rtl = getComputedStyle(track).direction === 'rtl';
    const current = () => Math.round(Math.abs(track.scrollLeft) / track.clientWidth);
    // The arriving slide settles: its picture eases to rest and its text follows. Web Animations are used
    // instead of a library because this file also runs inside sandboxed designs, where modules cannot load.
    let shown = 0;
    const settle = (i) => {
        if (reduce || i === shown || !slides[i]) return;
        shown = i;
        const ease = 'cubic-bezier(.22,.61,.36,1)';
        slides[i].querySelector('img')?.animate([{ transform: 'scale(1.08)' }, { transform: 'none' }], { duration: 900, easing: ease });
        slides[i].querySelectorAll('h3, .price, .offer-desc').forEach((el, n) => el.animate([{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none' }], { duration: 450, delay: 60 * n, easing: ease, fill: 'backwards' }));
    };
    const go = (i) => track.scrollTo({ left: (rtl ? -1 : 1) * i * track.clientWidth, behavior: reduce ? 'auto' : 'smooth' });

    dots.forEach((dot, i) => dot.addEventListener('click', () => go(i)));
    let raf = 0;
    track.addEventListener('scroll', () => {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(() => {
            const i = current();
            settle(i);
            dots.forEach((d, j) => d.setAttribute('aria-current', j === i ? 'true' : 'false'));
        });
    }, { passive: true });
    track.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
            e.preventDefault();
            const step = (e.key === 'ArrowRight') !== rtl ? 1 : -1;
            go(Math.min(slides.length - 1, Math.max(0, current() + step)));
        }
    });

    if (reduce) return;
    let paused = false;
    const pause = () => { paused = true; };
    const resume = () => { paused = false; };
    ['pointerdown', 'mouseenter', 'focusin'].forEach((ev) => track.addEventListener(ev, pause));
    ['mouseleave', 'focusout'].forEach((ev) => track.addEventListener(ev, resume));
    setInterval(() => {
        if (paused || document.hidden) return;
        go((current() + 1) % slides.length);
    }, 5000);
});
