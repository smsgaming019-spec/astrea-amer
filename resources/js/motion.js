/*
 * ASTREA dashboards — motion (unified brief part 6). Loaded only when the visitor allows motion
 * (html.motion, set before first paint) and the page has something to move.
 *
 * 1. Sequenced reveal: children of [data-reveal-group] rise 12 px and fade in, 70 ms apart, when the
 *    group comes into view. Only opacity and transform change, so nothing jumps and every control stays
 *    clickable and focusable during the move.
 * 2. Smooth expandable panels: <details> inside the page open and close by height.
 *    Lists of cards ([data-cards]) are watched card by card, so a very long list never waits off screen.
 * 3. Plan illustrations ([data-illus]): play once when visible, pause when scrolled away, replay on
 *    hover or keyboard focus of their card. Without JS or with reduced motion the final frame shows.
 */
import { gsap } from 'gsap';

const EASE = 'power2.out';

// ---- 1. Sequenced reveal -------------------------------------------------------------------------
const reveal = new IntersectionObserver((entries) => {
    entries.forEach(({ isIntersecting, target }) => {
        if (!isIntersecting) return;
        reveal.unobserve(target);
        gsap.to(target.children, { opacity: 1, y: 0, duration: 0.6, ease: EASE, stagger: 0.07, clearProps: 'opacity,transform' });
    });
}, { threshold: 0.12 });

document.querySelectorAll('[data-reveal-group]').forEach((group) => {
    gsap.set(group.children, { opacity: 0, y: 12 });
    group.classList.add('is-armed');
    reveal.observe(group);
});

// On a phone the chosen tab may sit outside the row: bring it into view.
document.querySelectorAll('.pill-tabs a.is-on').forEach((a) => {
    const row = a.closest('.pill-tabs');
    row.scrollLeft += a.getBoundingClientRect().left - row.getBoundingClientRect().left - (row.clientWidth - a.offsetWidth) / 2;
});

const cards = new IntersectionObserver((entries) => {
    const seen = entries.filter((e) => e.isIntersecting).map((e) => e.target);
    if (!seen.length) return;
    seen.forEach((el) => cards.unobserve(el));
    gsap.to(seen, { opacity: 1, y: 0, scale: 1, duration: 0.65, ease: 'power3.out', stagger: 0.06, clearProps: 'opacity,transform' });
}, { rootMargin: '0px 0px -4% 0px' });

document.querySelectorAll('[data-cards]').forEach((list) => {
    gsap.set(list.children, { opacity: 0, y: 26, scale: 0.97 });
    list.classList.add('is-armed');
    [...list.children].forEach((el) => cards.observe(el));
});

// ---- 2. Smooth expandable panels -----------------------------------------------------------------
document.querySelectorAll('main details:not([data-no-smooth])').forEach((details) => {
    const summary = details.querySelector(':scope > summary');
    if (!summary) return;
    const closedHeight = () => {
        const cs = getComputedStyle(details);
        return summary.getBoundingClientRect().height + parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom) + parseFloat(cs.borderTopWidth) + parseFloat(cs.borderBottomWidth);
    };
    summary.addEventListener('click', (event) => {
        event.preventDefault();
        gsap.killTweensOf(details);
        details.style.overflow = 'hidden';
        const done = () => gsap.set(details, { clearProps: 'height,overflow' });
        if (!details.open) {
            const from = details.getBoundingClientRect().height;
            details.open = true;
            gsap.fromTo(details, { height: from }, { height: details.scrollHeight, duration: 0.35, ease: EASE, onComplete: done });
        } else {
            gsap.to(details, { height: closedHeight(), duration: 0.28, ease: 'power2.inOut', onComplete: () => { details.open = false; done(); } });
        }
    });
});

// ---- 3. Plan illustrations -----------------------------------------------------------------------
const scenes = {
    // Essential: a phone comes near the NFC stand, the waves answer, the menu appears on its screen.
    essential(svg) {
        const tl = gsap.timeline({ paused: true });
        tl.from(svg.querySelector('.phone'), { x: -52, duration: 1.1, ease: 'power2.inOut' })
            .from(svg.querySelectorAll('.wave'), { opacity: 0, scale: 0.6, transformOrigin: '100% 50%', duration: 0.35, stagger: 0.12 }, '-=0.25')
            .from(svg.querySelectorAll('.menu > *'), { opacity: 0, y: 4, duration: 0.3, stagger: 0.08 }, '-=0.1');
        return tl;
    },
    // Growth: the Happy Hour countdown starts, then the offer slides in.
    growth(svg) {
        const text = svg.querySelector('.count');
        const final = text.textContent;
        const tick = { s: 60 };
        const tl = gsap.timeline({ paused: true, onStart: () => { tick.s = 60; } });
        tl.from(svg.querySelector('.clock'), { opacity: 0, y: 6, duration: 0.4, ease: EASE })
            .to(tick, {
                s: 57, duration: 1.5, ease: 'steps(3)',
                onUpdate: () => { text.textContent = `00:${String(Math.round(tick.s)).padStart(2, '0')}`.replace('00:60', '01:00'); },
                onComplete: () => { text.textContent = final; },
            })
            .from(svg.querySelector('.offer'), { x: 46, opacity: 0, duration: 0.7, ease: 'power3.out' }, 0.75)
            .from(svg.querySelector('.badge'), { scale: 0, transformOrigin: '50% 50%', duration: 0.35, ease: 'back.out(2)' }, '-=0.2');
        return tl;
    },
    // Premium: six points are there, the seventh fills gold, the reward wheel appears and turns once.
    premium(svg) {
        const tl = gsap.timeline({ paused: true });
        tl.from(svg.querySelectorAll('.pt'), { scale: 0, transformOrigin: '50% 50%', duration: 0.3, stagger: 0.07, ease: 'back.out(2)' })
            .from(svg.querySelector('.pt7'), { scale: 0, transformOrigin: '50% 50%', duration: 0.45, ease: 'back.out(3)' }, '+=0.1')
            .from(svg.querySelector('.wheel'), { opacity: 0, scale: 0.7, transformOrigin: '50% 50%', duration: 0.45, ease: EASE })
            .from(svg.querySelector('.disc'), { rotation: -320, svgOrigin: svg.querySelector('.disc').dataset.origin, duration: 1.6, ease: 'power3.out' }, '-=0.25');
        return tl;
    },
};

const timelines = new Map();
const watch = new IntersectionObserver((entries) => {
    entries.forEach(({ isIntersecting, target }) => {
        const tl = timelines.get(target);
        if (!tl) return;
        if (isIntersecting && tl.progress() < 1) tl.play();
        else if (!isIntersecting) tl.pause();
    });
}, { threshold: 0.5 });

document.querySelectorAll('[data-illus]').forEach((svg) => {
    const build = scenes[svg.dataset.illus];
    if (!build) return;
    const tl = build(svg);
    timelines.set(svg, tl);
    watch.observe(svg);
    const card = svg.closest('article') || svg;
    const replay = () => { if (tl.progress() === 1) tl.restart(); };
    card.addEventListener('mouseenter', replay);
    card.addEventListener('focusin', replay);
});
