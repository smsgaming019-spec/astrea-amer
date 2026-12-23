// "Watch how it works": each demo plays itself, step by step, like a short video.
// The tour presses the demo's own buttons, so what it shows is exactly what the demo does.
// Everything stays in the browser with the fictional business; nothing is sent or stored.
// Controls: pause / resume, replay, stop. With reduced motion the steps still play, without the ring pulse.
import { t } from './strings.js';
import { $, $$, reduced } from './env.js';

const STOP = Symbol('stop');

/* ---------- steps per bundle ----------
   Each step: caption key, optional target (element to ring), optional async action, then a pause. */
const SCRIPTS = {
  essential: (p, run) => [
    { cap: 'tour.s.1', target: () => $('[data-screen="essential"]', p), wait: 2400 },
    { cap: 'tour.s.2', target: () => $('[data-screen="essential"]', p), act: () => run.click($('[data-cat="1"]', p), 500), wait: 1800 },
    { cap: 'tour.s.3', target: () => $('[data-es-blocks]', p), act: async () => {
      await run.click($('[data-up="hours"]', p), 1200);
      await run.click($('[data-block-switch="links"]', p), 1200);
      await run.click($('[data-block-switch="links"]', p), 300);
    }, wait: 1600 },
    { cap: 'tour.s.4', target: () => $('[data-es-form]', p), act: async () => {
      await run.type($('[data-es-price]', p), '2.50');
      await run.click($('[data-es-form] button', p), 300);
    }, wait: 2000 },
    { cap: 'tour.s.5', target: () => $('[data-es-colours]', p), act: async () => {
      await run.click($('[data-colour="1"]', p), 1100);
      await run.click($('[data-colour="2"]', p), 300);
    }, wait: 1800 },
    { cap: 'tour.end', wait: 0 },
  ],
  loyalty: (p, run) => [
    { cap: 'tour.l.1', target: () => $('[data-act="tap"]', p), act: () => run.click($('[data-act="tap"]', p)), wait: 1400 },
    { cap: 'tour.l.2', target: () => $('.keys', p), act: () => run.keys(p, '2', '5', '8', '0'), wait: 1600 },
    { cap: 'tour.l.2b', target: () => $('[data-confirm-purchase]', p), act: () => run.click($('[data-confirm-purchase]', p), 900), wait: 600 },
    { cap: 'tour.l.3', target: () => $('.stamps', p), wait: 2200 },
    { cap: 'tour.l.4', target: () => $('[data-act="tap"]', p), act: () => run.click($('[data-act="tap"]', p)), wait: 2200 },
    { cap: 'tour.l.5', target: () => $('[data-next-day]', p), act: async () => {
      for (let i = 0; i < 6; i++) {
        await run.click($('[data-next-day]', p), i === 0 ? 900 : 250);
        await run.click($('[data-act="tap"]', p), 250);
        await run.keys(p, '2', '5', '8', '0', 110);
        await run.click($('[data-confirm-purchase]', p), 200);
      }
    }, wait: 900 },
    { cap: 'tour.l.6', target: () => $('[data-act="wheel"]', p), act: () => run.click($('[data-act="wheel"]', p), 800), wait: 4600 },
    { cap: () => ($('[data-redeem]', p) ? 'tour.l.7' : 'tour.l.7none'), target: () => $('[data-codes]', p), wait: 2600 },
    { cap: () => ($('[data-redeem]', p) ? 'tour.l.8' : 'tour.l.8none'), target: () => $('[data-redeem]', p) || $('[data-screen="loyalty"]', p), act: () => run.click($('[data-redeem]', p)), wait: 2600 },
    { cap: 'tour.end', wait: 0 },
  ],
  marketing: (p, run) => [
    { cap: 'tour.k.1', target: () => $('[data-screen="marketing"]', p), wait: 2400 },
    { cap: 'tour.k.2', target: () => $('[data-themes]', p), act: async () => {
      await run.click($('[data-theme-i="1"]', p), 700);
      await run.click($('[data-theme-i="4"]', p), 1100);
      await run.click($('[data-theme-i="2"]', p), 300);
    }, wait: 1600 },
    { cap: 'tour.k.3', target: () => $('[data-mk="event"]', p), act: () => run.click($('[data-mk="event"]', p), 500), wait: 3000 },
    { cap: 'tour.k.4', target: () => $('[data-mk="campaign"]', p), act: () => run.click($('[data-mk="campaign"]', p), 500), wait: 4200 },
    { cap: 'tour.k.5', target: () => $('[data-mk="campaign"]', p), act: async () => {
      await run.click($('[data-mk="campaign"]', p), 500);
      await run.click($('[data-mk="event"]', p), 300);
    }, wait: 2400 },
    { cap: 'tour.end', wait: 0 },
  ],
  engagement: (p, run) => [
    { cap: 'tour.e.1', target: () => $('[data-screen="engagement"]', p), wait: 2600 },
    { cap: 'tour.e.2', target: () => $('[data-screen="engagement"]', p), act: async () => {
      await run.click($('[data-screen="engagement"] [data-act="survey"]', p), 900);
      await run.click($('[data-rate="5"]', p), 700);
      await run.click($('[data-act="send"]', p), 300);
    }, wait: 1800 },
    { cap: 'tour.e.3', target: () => $('[data-e="avg"]', p)?.closest('div') ?? null, wait: 2400 },
    { cap: 'tour.e.4', target: () => $('[data-screen="engagement"]', p), act: async () => {
      await run.click($('[data-screen="engagement"] [data-act="home"]', p), 500);
      await run.click($('[data-screen="engagement"] [data-act="draw"]', p), 700);
      await run.type($('#d-name', p), t('tour.e.name'));
      await run.type($('#d-phone', p), '70 123 456');
      await run.click($('#d-consent', p), 500);
      await run.click($('[data-drawform] button[type="submit"]', p), 300);
    }, wait: 1800 },
    { cap: 'tour.e.5', target: () => $('[data-pick]', p), act: () => run.click($('[data-pick]', p), 300), wait: 2200 },
    { cap: 'tour.e.6', target: () => $('[data-w="confirm"]', p), act: () => run.click($('[data-w="confirm"]', p), 300), wait: 2200 },
    { cap: 'tour.end', wait: 0 },
  ],
};

// Bring what the tour is pressing into view (on phones the owner panel sits below the phone).
function show(el, bar) {
  if (!el) return;
  const r = el.getBoundingClientRect();
  const top = bar.getBoundingClientRect().bottom + 8;
  if (r.top >= top && r.bottom <= innerHeight - 8) return;
  const y = scrollY + r.top - top - Math.max(0, (innerHeight - top - r.height) / 3);
  if (window.__lenis) window.__lenis.scrollTo(y, { immediate: reduced(), duration: 0.9 });
  else window.scrollTo({ top: y, behavior: reduced() ? 'auto' : 'smooth' });
}

export function initTours() {
  $$('[data-tour]').forEach((bar) => setup(bar));
}

function setup(bar) {
  const key = bar.dataset.tour;
  const panel = bar.closest('[data-panel]');
  const startBtn = $(`[data-tour-start="${key}"]`, panel);
  const capEl = $('[data-tour-cap]', bar);
  const stepEl = $('[data-tour-step]', bar);
  const progress = $('[data-tour-progress]', bar);
  const pauseBtn = $('[data-tour-pause]', bar);
  let session = 0;
  let paused = false;
  let ring = null;
  let ringOf = null; // how to find the current target again after the phone screen redraws

  const setRing = (find) => {
    ring?.classList.remove('is-tour-target');
    ringOf = find || null;
    ring = find?.() || null;
    ring?.classList.add('is-tour-target');
  };
  new MutationObserver(() => {
    if (ringOf && (!ring || !ring.isConnected)) {
      ring = ringOf() || null;
      ring?.classList.add('is-tour-target');
    }
  }).observe(panel, { childList: true, subtree: true });

  const playing = () => !bar.hidden;
  const label = () => { pauseBtn.querySelector('span').textContent = t(paused ? 'tour.resume' : 'tour.pause'); };

  // Waits in small slices so pause and stop answer at once.
  const sleep = async (ms, id) => {
    let left = ms;
    while (left > 0) {
      if (id !== session) throw STOP;
      await new Promise((r) => setTimeout(r, 50));
      if (!paused) left -= 50;
    }
    if (id !== session) throw STOP;
  };

  const runner = (id) => ({
    async click(el, after = 400) {
      if (!el) return;
      await sleep(0, id);
      el.click();
      await sleep(after, id);
    },
    async keys(p, ...seq) {
      const gap = typeof seq[seq.length - 1] === 'number' ? seq.pop() : 380;
      for (const k of seq) {
        const b = $(`[data-key="${k}"]`, p);
        if (!b) return;
        b.classList.add('is-pressed');
        b.click();
        await sleep(gap, id);
      }
    },
    async type(input, text) {
      if (!input) return;
      input.focus({ preventScroll: true });
      input.value = '';
      for (const ch of text) { input.value += ch; await sleep(70, id); }
      await sleep(250, id);
    },
  });

  async function play() {
    const id = ++session;
    paused = false;
    label();
    bar.hidden = false;
    panel.dataset.touring = '1';
    startBtn?.setAttribute('aria-expanded', 'true');
    $(`[data-reset="${key}"]`, panel)?.click();
    const steps = SCRIPTS[key](panel, runner(id));
    try {
      for (let i = 0; i < steps.length; i++) {
        const s = steps[i];
        const cap = typeof s.cap === 'function' ? s.cap() : s.cap;
        capEl.textContent = t(cap);
        stepEl.textContent = t('tour.step', { n: i + 1, total: steps.length });
        progress.style.setProperty('--p', `${((i + 1) / steps.length) * 100}%`);
        setRing(s.target);
        show(ring, bar);
        await sleep(700, id); // let the caption be read before anything moves
        if (s.act) await s.act();
        setRing(s.target);
        show(ring, bar);
        await sleep(s.wait, id);
      }
      setRing(null);
      bar.dataset.done = '1';
      delete panel.dataset.touring;
    } catch (e) {
      if (e !== STOP) throw e;
    }
  }

  function stop() {
    session++;
    setRing(null);
    delete panel.dataset.touring;
    bar.hidden = true;
    delete bar.dataset.done;
    startBtn?.setAttribute('aria-expanded', 'false');
    startBtn?.focus({ preventScroll: true });
  }

  startBtn?.addEventListener('click', () => { delete bar.dataset.done; play(); });
  $('[data-tour-replay]', bar).addEventListener('click', () => { delete bar.dataset.done; play(); });
  $('[data-tour-stop]', bar).addEventListener('click', stop);
  pauseBtn.addEventListener('click', () => { paused = !paused; label(); });
  // A tab change or "Start over" by hand ends the tour.
  new MutationObserver(() => { if (panel.hidden && playing()) stop(); }).observe(panel, { attributes: true, attributeFilter: ['hidden'] });
  $(`[data-reset="${key}"]`, panel)?.addEventListener('click', (e) => { if (e.isTrusted && playing()) stop(); });

  // Opened with ?tour=1 (owner dashboard "Watch how it works"): start on its own.
  if (new URLSearchParams(location.search).get('tour') === '1' && !panel.hidden) setTimeout(play, 600);
}
