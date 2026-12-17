/**
 * ASTREA marketing website motion.
 * - Everything is readable without this file (no-js) and with reduced motion (no intro, no smooth scroll, no reveals).
 * - The 3D scenes (three.js) load lazily, only on capable devices, only when their stage nears the viewport.
 *   Otherwise the CSS card stays as the light fallback.
 */
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

const root = document.documentElement;
const rtl = root.dir === 'rtl';
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const EASE = 'power3.out';

/* ── Mobile menu (always, motion or not) ── */
const toggle = document.querySelector('[data-menu-toggle]');
const mobileNav = document.querySelector('[data-mobile-nav]');
toggle?.addEventListener('click', () => {
    const open = toggle.getAttribute('aria-expanded') !== 'true';
    toggle.setAttribute('aria-expanded', String(open));
    mobileNav.hidden = !open;
    document.body.style.overflow = open ? 'hidden' : '';
    lenis?.[open ? 'stop' : 'start']();
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && toggle?.getAttribute('aria-expanded') === 'true') { toggle.click(); toggle.focus(); }
});

/* ── Product viewer tabs (always) ── */
const viewer = document.querySelector('[data-viewer]');
let viewerScene = null;
if (viewer) {
    const tabs = [...viewer.querySelectorAll('[role=tab]')];
    const select = (tab) => {
        tabs.forEach((t) => {
            const on = t === tab;
            t.setAttribute('aria-selected', String(on));
            t.tabIndex = on ? 0 : -1;
            document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
        });
        const key = tab.dataset.model;
        viewer.querySelectorAll('[data-fallback]').forEach((el) => { el.hidden = el.dataset.fallback !== key; });
        viewerScene?.show(key);
    };
    tabs.forEach((t, i) => {
        t.tabIndex = i === 0 ? 0 : -1;
        t.addEventListener('click', () => select(t));
        t.addEventListener('keydown', (e) => {
            const dir = { ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1 }[e.key];
            if (!dir) return;
            const next = tabs[(i + dir + tabs.length) % tabs.length];
            next.focus(); select(next);
        });
    });
}

/* ── Smooth scroll ── */
let lenis = null;
if (!reduced) {
    lenis = new Lenis({ lerp: 0.1, wheelMultiplier: 1, touchMultiplier: 1.4 });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((t) => lenis.raf(t * 1000));
    gsap.ticker.lagSmoothing(0);
}
document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href^="#"]');
    if (!a || a.getAttribute('href').length < 2) return;
    const target = document.querySelector(a.getAttribute('href'));
    if (!target) return;
    e.preventDefault();
    lenis ? lenis.scrollTo(target, { duration: 1.4 }) : target.scrollIntoView();
    target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
});

/* ── Header: hides on the way down, returns on the way up; turns light over light sections ── */
const header = document.querySelector('[data-header]');
let lastY = window.scrollY;
const onScroll = () => {
    const y = window.scrollY;
    header.classList.toggle('is-solid', y > 40);
    header.classList.toggle('is-hidden', y > 400 && y > lastY && toggle?.getAttribute('aria-expanded') !== 'true');
    lastY = y;
    const probe = document.elementsFromPoint(window.innerWidth / 2, header.offsetHeight / 2).find((el) => !header.contains(el) && el.closest('[data-theme]'));
    header.classList.toggle('is-light', y > 40 && probe?.closest('[data-theme]')?.dataset.theme === 'light');
};
window.addEventListener('scroll', onScroll, { passive: true });
onScroll();

/* ── Text: split into lines of words (never letters, so Arabic keeps its joins) ── */
function splitLines(el) {
    const original = el.innerHTML;
    const words = el.textContent.trim().split(/\s+/);
    el.innerHTML = words.map((w) => `<span class="w">${w.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]))}</span>`).join(' ');
    const lines = [];
    let top = null;
    el.querySelectorAll('.w').forEach((w) => {
        if (top === null || Math.abs(w.offsetTop - top) > 4) { lines.push([]); top = w.offsetTop; }
        lines[lines.length - 1].push(w.textContent);
    });
    el.setAttribute('aria-label', el.textContent.trim().replace(/\s+/g, ' '));
    el.innerHTML = lines.map((l) => `<span class="line" aria-hidden="true"><span>${l.join(' ')}</span></span>`).join('');
    el.classList.add('is-split');
    return { lines: el.querySelectorAll('.line > span'), revert: () => { el.innerHTML = original; el.removeAttribute('aria-label'); } };
}

function animateIn(el, delay = 0) {
    if (el.matches('[data-split]')) {
        const s = splitLines(el);
        gsap.fromTo(s.lines, { yPercent: 110 }, { yPercent: 0, duration: 1.1, ease: 'expo.out', stagger: 0.09, delay, onComplete: s.revert });
    } else {
        gsap.to(el, { opacity: 1, y: 0, duration: 1, ease: EASE, delay, clearProps: 'transform' });
    }
}

/* ── Opening (home only, once per visit) ── */
function playIntro() {
    const intro = document.querySelector('[data-intro]');
    if (!intro) return Promise.resolve();
    let seen = false;
    try { seen = sessionStorage.getItem('astrea-intro') === '1'; sessionStorage.setItem('astrea-intro', '1'); } catch { /* private mode */ }
    if (reduced || seen) { intro.classList.add('is-done'); return Promise.resolve(); }
    return new Promise((resolve) => {
        lenis?.stop();
        const finish = () => { tl.progress(1); };
        const skip = intro.querySelector('[data-intro-skip]');
        skip.tabIndex = 0;
        skip.addEventListener('click', finish);
        // The official mark is only faded in (its wrapper), never transformed or redrawn.
        const tl = gsap.timeline({ onComplete: () => { intro.classList.add('is-done'); lenis?.start(); resolve(); } });
        tl.to('.intro-logo', { opacity: 1, duration: 1.1, ease: 'power2.inOut' })
            .to('.intro-arc path', { strokeDashoffset: 0, duration: 1.1, ease: 'power2.inOut' }, '-=0.5')
            .to({}, { duration: 0.35 })
            .to('.intro-logo, .intro-arc, .intro-skip', { opacity: 0, duration: 0.45, ease: 'power2.in' })
            .to(intro, { clipPath: 'inset(0 0 100% 0)', duration: 0.95, ease: 'expo.inOut' }, '-=0.1');
        intro.style.clipPath = 'inset(0 0 0% 0)';
    });
}

/* ── Magnetic buttons (fine pointers only) ── */
function magnetic() {
    if (!finePointer || reduced) return;
    document.querySelectorAll('[data-magnetic]').forEach((el) => {
        const inner = el.firstElementChild;
        const xTo = gsap.quickTo(el, 'x', { duration: 0.6, ease: 'power3' });
        const yTo = gsap.quickTo(el, 'y', { duration: 0.6, ease: 'power3' });
        el.addEventListener('pointermove', (e) => {
            const r = el.getBoundingClientRect();
            const dx = e.clientX - (r.left + r.width / 2);
            const dy = e.clientY - (r.top + r.height / 2);
            xTo(dx * 0.22); yTo(dy * 0.32);
            gsap.to(inner, { x: dx * 0.1, y: dy * 0.12, duration: 0.6, ease: 'power3' });
        });
        el.addEventListener('pointerleave', () => { xTo(0); yTo(0); gsap.to(inner, { x: 0, y: 0, duration: 0.8, ease: 'elastic.out(1, 0.5)' }); });
    });
}

/* ── 3D: only where it can run smoothly ── */
function canRun3D() {
    if (reduced) return false;
    if (navigator.connection?.saveData) return false;
    if (navigator.deviceMemory && navigator.deviceMemory < 4) return false;
    if (navigator.hardwareConcurrency && navigator.hardwareConcurrency < 4) return false;
    // Phones and small tablets keep the light CSS objects: smoother scrolling and battery.
    if (window.matchMedia('(pointer: coarse)').matches && Math.min(screen.width, screen.height) < 768) return false;
    try {
        const c = document.createElement('canvas');
        return !!(c.getContext('webgl2') || c.getContext('webgl'));
    } catch { return false; }
}

const scenes = {};
function mount3D(onReady) {
    const stages = [...document.querySelectorAll('[data-three]')];
    if (!stages.length || !canRun3D()) return false;
    const io = new IntersectionObserver((entries) => {
        entries.forEach(async (entry) => {
            if (!entry.isIntersecting) return;
            io.unobserve(entry.target);
            const el = entry.target;
            el.classList.add('is-loading');
            try {
                const { createScene } = await import('./three/scene.js');
                const scene = await createScene(el, { mode: el.dataset.three, rtl, finePointer });
                scenes[el.dataset.three] = scene;
                el.classList.remove('is-loading');
                el.classList.add('is-3d');
                onReady(el.dataset.three, scene);
            } catch (err) {
                el.classList.remove('is-loading');
                console.warn('3D view unavailable, showing the static card.', err);
            }
        });
    }, { rootMargin: '300px 0px' });
    stages.forEach((s) => io.observe(s));
    return true;
}

/* ── Story (home): chapters drive the stage ── */
function story() {
    const el = document.querySelector('[data-story]');
    if (!el) return;
    const bar = el.querySelector('[data-story-progress]');
    const chapters = [...el.querySelectorAll('.chapter')];
    let progress = 0;

    // CSS fallback choreography: the phone approaches the card, then turns to show the page.
    const fb = el.querySelector('.story__fallback');
    const fbCard = fb?.querySelector('.pcard');
    const fbPhone = fb?.querySelector('.pphone');
    const sign = rtl ? -1 : 1;
    const fbTl = fb && !reduced ? gsap.timeline({ paused: true })
        .fromTo(fbCard, { rotateY: -18 * sign, rotateX: 12, transformPerspective: 1200 }, { rotateY: 0, rotateX: 0, duration: 1 })
        .fromTo(fbPhone, { x: 220 * sign, y: -60, opacity: 0, rotate: 12 * sign }, { x: -80 * sign, y: -10, opacity: 1, rotate: -6 * sign, duration: 1 }, 0.6)
        .to(fbPhone, { x: 0, y: 0, rotate: 0, scale: 1.08, duration: 1 })
        .to(fbCard, { opacity: 0.35, scale: 0.92, duration: 1 }, '<')
        .to(fbPhone, { scale: 1, duration: 1 }) : null;

    ScrollTrigger.create({
        trigger: el,
        start: 'top top',
        end: 'bottom bottom',
        scrub: reduced ? false : 0.6,
        onUpdate: (self) => {
            progress = self.progress;
            if (bar) bar.style.transform = `scaleY(${progress})`;
            scenes.story?.setProgress(progress);
            if (!scenes.story) fbTl?.progress(progress);
        },
    });
    chapters.forEach((ch) => {
        if (reduced) return;
        gsap.fromTo(ch.children, { opacity: 0, y: 40 }, {
            opacity: 1, y: 0, stagger: 0.08, ease: EASE, duration: 1,
            scrollTrigger: { trigger: ch, start: 'top 70%', end: 'bottom 30%', toggleActions: 'play reverse play reverse' },
        });
    });
}

/* ── Boot ── */
const reveals = [...document.querySelectorAll('[data-reveal], [data-split]')];
if (!reduced) {
    root.classList.add('motion');
}

playIntro().then(() => {
    if (reduced) return;
    // Hero / page-hero content enters together; everything else reveals on scroll.
    const first = document.querySelector('.hero, .page-hero');
    const heroItems = first ? [...first.querySelectorAll('[data-reveal], [data-split]')] : [];
    heroItems.forEach((el, i) => animateIn(el, 0.1 + i * 0.12));
    reveals.filter((el) => !heroItems.includes(el)).forEach((el) => {
        ScrollTrigger.create({ trigger: el, start: 'top 88%', once: true, onEnter: () => animateIn(el) });
    });
    magnetic();
    // Hairlines draw in on page heroes.
    gsap.from('.page-hero .ascent line, .hero .ascent line', { opacity: 0, duration: 1.6, ease: 'power2.out', stagger: 0.08 });
    gsap.from('.cta__arc path', { strokeDasharray: 700, strokeDashoffset: 700, duration: 1.8, ease: 'power2.inOut', scrollTrigger: { trigger: '.cta', start: 'top 75%' } });
});

story();
mount3D((mode, scene) => {
    if (mode === 'story') ScrollTrigger.refresh();
    if (mode === 'viewer') {
        viewerScene = scene;
        const sel = viewer?.querySelector('[aria-selected=true]');
        if (sel) scene.show(sel.dataset.model);
    }
});

// Keep scroll positions right after fonts load (line heights change).
document.fonts?.ready.then(() => ScrollTrigger.refresh());
