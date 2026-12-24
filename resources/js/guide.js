// The Super Admin's guide: search in the index; on a guide, the steps in view light up one after another.
const search = document.querySelector('[data-guide-search]');
if (search) {
    search.hidden = false;
    const plain = (s) => s.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f\u064b-\u0652]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي');
    const items = [...document.querySelectorAll('[data-guide-item]')].map((el) => [el, plain(el.dataset.guideItem)]);
    search.querySelector('input').addEventListener('input', (e) => {
        const words = plain(e.target.value).split(/\s+/).filter(Boolean);
        items.forEach(([el, text]) => { el.hidden = !words.every((w) => text.includes(w)); });
        document.querySelectorAll('[data-guide-group]').forEach((g) => { g.hidden = !g.querySelector('[data-guide-item]:not([hidden])'); });
        document.querySelector('[data-guide-none]').hidden = items.some(([el]) => !el.hidden);
    });
}

const list = document.querySelector('[data-guide-steps]');
if (list && document.documentElement.classList.contains('motion')) {
    const steps = [...list.children];
    const seen = new Set();
    const pause = document.querySelector('[data-guide-pause]');
    let on = -1;
    let paused = false;
    const next = () => {
        if (paused || document.hidden || !seen.size) return;
        for (let i = 1; i <= steps.length; i++) {
            const at = (on + i + steps.length) % steps.length;
            if (!seen.has(steps[at])) continue;
            steps[on]?.classList.remove('is-on');
            void steps[at].offsetWidth; // a single visible step plays again
            steps[at].classList.add('is-on');
            on = at;
            return;
        }
    };
    const watch = new IntersectionObserver((entries) => entries.forEach((e) => (e.isIntersecting ? seen.add(e.target) : seen.delete(e.target))), { threshold: 0.6 });
    steps.forEach((s) => watch.observe(s));
    list.classList.add('is-playing');
    setTimeout(next, 500);
    setInterval(next, 3200);
    pause.hidden = false;
    pause.addEventListener('click', () => {
        paused = !paused;
        list.classList.toggle('is-playing', !paused);
        pause.textContent = paused ? pause.dataset.play : pause.dataset.pause;
        if (!paused) next();
    });
}
