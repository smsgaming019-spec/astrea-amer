// Four demos that run entirely in the browser with a fictional business.
// Nothing is stored. Each one shows the customer's phone and the owner's view.
import { gsap } from 'gsap';
import { animate } from 'motion';
import { t } from './strings.js';
import { reduced, $, $$ } from './env.js';
import { initTabs } from './pages.js';
import { initTours } from './tour.js';

const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const check = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8.5l3 3 7-7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

function logger(name) {
  const list = $(`[data-log="${name}"]`);
  const entries = [];
  const paint = () => { list.innerHTML = entries.map((e) => `<li>${esc(t(e.key, e.vars))}</li>`).join(''); };
  return {
    add(key, vars = {}) { entries.unshift({ key, vars }); paint(); },
    clear() { entries.length = 0; paint(); },
    paint,
  };
}

function toast(screen, msg) {
  const el = $('[data-toast]', screen);
  if (!el) return;
  el.hidden = false;
  el.textContent = msg;
  if (!reduced()) animate(el, { opacity: [0, 1], y: [6, 0] }, { duration: 0.3 });
}

/* =================================================================== */
/* Essential: the website itself                                       */
/* =================================================================== */
function essentialDemo() {
  const screen = $('[data-screen="essential"]');
  const phone = $('[data-es-phone]');
  const log = logger('essential');
  const blocks = $('[data-es-blocks]');
  const colours = $('[data-es-colours]');
  const price = $('[data-es-price]');
  const COLOURS = [['#1f2624', '#f4f0e8', '#e9a052'], ['#ffffff', '#231f20', '#8a6a32'], ['#f3e4dc', '#3b1f24', '#9c3f4a']];
  const NAMES = { links: 's.links', menu: 's.menu', hours: 's.hours' };
  let S;

  const reset = () => {
    S = { order: ['links', 'menu', 'hours'], off: {}, colour: 0, price: 2, open: 0 };
    price.value = '2.00';
    log.clear();
    sync();
  };

  const row = (label, end) => `<span style="display:flex;justify-content:space-between;gap:12px;padding:7px 0;font-size:.84rem"><span>${esc(label)}</span><span dir="ltr">${esc(end)}</span></span>`;
  const html = {
    links: () => ['k.instagram', 's.whatsapp', 'k.map'].map((k) => `<button type="button" data-noop style="display:flex;justify-content:space-between;align-items:center;width:100%;min-height:46px;padding:0 14px;margin-bottom:8px;border-radius:12px;font-size:.88rem;font-weight:550;background:color-mix(in srgb,var(--pfg) 7%,transparent)">${esc(t(k))}<span aria-hidden="true">›</span></button>`).join(''),
    menu: () => `<b style="font-size:.95rem">${esc(t('s.menu'))}</b>` + [
      ['s.cat.1', [['s.item.1', S.price], ['s.item.2', 4.5]]],
      ['s.cat.2', [['s.item.3', 6], ['s.item.4', 3]]],
    ].map(([cat, items], i) => `<div style="border-top:1px solid color-mix(in srgb,var(--pfg) 16%,transparent);margin-top:8px">
      <button type="button" data-cat="${i}" aria-expanded="${S.open === i}" style="display:flex;justify-content:space-between;width:100%;min-height:44px;align-items:center;font-weight:600;font-size:.86rem">${esc(t(cat))}<span aria-hidden="true" style="color:var(--pac)">${S.open === i ? '−' : '+'}</span></button>
      ${S.open === i ? items.map(([k, v]) => row(t(k), `${v.toFixed(2)} USD`)).join('') : ''}</div>`).join(''),
    hours: () => `<b style="font-size:.95rem">${esc(t('s.hours'))}</b>${row(t('s.days.1'), '08:00 – 22:00')}${row(t('s.days.2'), '09:00 – 01:00')}`,
  };

  function sync() {
    const [bg, fg, ac] = COLOURS[S.colour];
    phone.style.setProperty('--pbg', bg);
    phone.style.setProperty('--pfg', fg);
    phone.style.setProperty('--pac', ac);
    screen.innerHTML = `<div class="pg-head"><div class="pg-logo">YB</div><div class="pg-name">${esc(t('business'))}</div></div>
      ${S.order.filter((k) => !S.off[k]).map((k) => `<div data-block="${k}" style="margin-bottom:20px">${html[k]()}</div>`).join('')}
      <p class="toast" data-toast hidden></p>
      <p style="text-align:center;font-size:.7rem;opacity:.6">Powered by ASTREA</p>`;
    blocks.innerHTML = S.order.map((k, i) => `<li class="plan__head" style="padding:.35rem 0"><span>${esc(t(NAMES[k]))}</span><span style="display:flex;gap:.4rem;align-items:center">
      <button type="button" class="btn btn--ghost btn--sm" data-up="${k}" ${i ? '' : 'disabled'} aria-label="${esc(t('s.up', { name: t(NAMES[k]) }))}"><span>↑</span></button>
      <button class="switch${S.off[k] ? '' : ' is-on'}" type="button" role="switch" aria-checked="${!S.off[k]}" data-block-switch="${k}" aria-label="${esc(t(NAMES[k]))}"></button></span></li>`).join('');
    colours.innerHTML = COLOURS.map(([b, , a], i) => `<button type="button" data-colour="${i}" aria-pressed="${S.colour === i}"><i style="background:${b};box-shadow:inset 0 0 0 1px rgba(128,128,128,.4),inset -8px 0 0 ${a}"></i>${esc(t('s.colour.' + i))}</button>`).join('');
  }

  // The block that moved or appeared settles into place, so the eye finds it.
  const settle = (k) => {
    const el = $(`[data-block="${k}"]`, screen);
    if (el && !reduced()) animate(el, { opacity: [0.2, 1], y: [14, 0] }, { duration: 0.45 });
  };

  blocks.addEventListener('click', (e) => {
    const up = e.target.closest('[data-up]')?.dataset.up;
    const sw = e.target.closest('[data-block-switch]')?.dataset.blockSwitch;
    if (up) {
      const i = S.order.indexOf(up);
      S.order.splice(i - 1, 0, S.order.splice(i, 1)[0]);
      log.add('s.log.up', { name: t(NAMES[up]) });
    } else if (sw) {
      S.off[sw] = !S.off[sw];
      log.add(S.off[sw] ? 's.log.off' : 's.log.on', { name: t(NAMES[sw]) });
    } else return;
    sync();
    settle(up || sw);
    blocks.querySelector(up ? `[data-up="${up}"]:not(:disabled), [data-block-switch="${up}"]` : `[data-block-switch="${sw}"]`)?.focus({ preventScroll: true });
  });
  colours.addEventListener('click', (e) => {
    const b = e.target.closest('[data-colour]');
    if (!b) return;
    S.colour = +b.dataset.colour;
    log.add('s.log.colour', { name: t('s.colour.' + S.colour) });
    sync();
  });
  $('[data-es-form]').addEventListener('submit', (e) => {
    e.preventDefault();
    const v = Number(price.value);
    if (!(v >= 0 && v < 1000) || price.value === '') return;
    S.price = v;
    S.open = 0;
    S.off.menu = false;
    log.add('s.log.price', { name: t('s.item.1'), price: v.toFixed(2) });
    sync();
    settle('menu');
  });
  screen.addEventListener('click', (e) => {
    const cat = e.target.closest('[data-cat]');
    if (cat) { S.open = S.open === +cat.dataset.cat ? -1 : +cat.dataset.cat; sync(); }
    if (e.target.closest('[data-noop]')) toast(screen, t('k.noop'));
  });
  $('[data-reset="essential"]').addEventListener('click', reset);
  reset();
}

/* =================================================================== */
/* Loyalty                                                             */
/* =================================================================== */
function loyaltyDemo() {
  const screen = $('[data-screen="loyalty"]');
  const log = logger('loyalty');
  const NAME = t('l.sample');
  const PRIZES = [
    { key: 'prize.1', w: 3 }, { key: 'prize.0', w: 2, none: true }, { key: 'prize.2', w: 2 },
    { key: 'prize.3', w: 2 }, { key: 'prize.0', w: 0, none: true }, { key: 'prize.1', w: 0 },
  ];
  let S;
  let timer;
  const reset = () => {
    clearInterval(timer);
    S = { day: 1, stamps: 0, lastDay: 0, view: 'card', pin: '', left: 45, codes: [], prize: null, code: null, fresh: -1, claim: null };
    log.clear();
    render();
    owner();
  };

  const owner = () => {
    $('[data-o="day"]').textContent = S.day;
    $('[data-o="visits"]').textContent = S.stamps;
    $('[data-o="codes"]').textContent = S.codes.length;
    const cp = $('[data-confirm-purchase]');
    cp.disabled = !S.claim;
    cp.querySelector('[data-claim-code]').textContent = S.claim || '';
    const ul = $('[data-codes]');
    ul.innerHTML = S.codes.length
      ? S.codes.map((c, i) => `<li><span>${esc(c.code)} · <span class="muted">${esc(t(c.prize))}</span></span>${c.done
        ? `<span class="tag">${esc(t('l.redeemed'))}</span>`
        : `<button class="btn btn--sm btn--ghost" type="button" data-redeem="${i}">${esc(t('l.redeem'))}</button>`}</li>`).join('')
      : `<li class="muted">${esc(t('l.nocodes'))}</li>`;
  };

  const stampsHTML = () => Array.from({ length: 7 }, (_, i) => `<span class="stamp${i < S.stamps ? ' is-on' : ''}"${i === S.fresh ? ' data-fresh' : ''}>${i < S.stamps ? check : ''}</span>`).join('');

  const views = {
    card: () => `
      <div class="pg-head"><div class="pg-logo">YB</div><div class="pg-name">${esc(t('l.hello', { name: NAME }))}</div></div>
      <div class="pg-card">
        <div style="display:flex;justify-content:space-between;font-size:.85rem"><b>${esc(t('l.stamps'))}</b><span>${esc(t('l.count', { n: S.stamps, total: 7 }))}</span></div>
        <div class="stamps" role="img" aria-label="${esc(t('l.count', { n: S.stamps, total: 7 }))}">${stampsHTML()}</div>
        <p style="font-size:.78rem;opacity:.7">${esc(t('l.cardnote'))}</p>
      </div>
      <p style="margin-top:14px"><button class="pg-btn" type="button" data-act="tap">${esc(t('l.tap'))}</button></p>
      <p class="toast" data-toast hidden style="margin-top:12px"></p>`,
    pin: () => `
      <div class="pg-head"><div class="pg-name">${esc(t('l.pin'))}</div><p style="font-size:.78rem;opacity:.7">${esc(t('l.pinhint'))}</p></div>
      <div class="pin" aria-hidden="true">${Array.from({ length: 4 }, (_, i) => `<i class="${i < S.pin.length ? 'is-on' : ''}"></i>`).join('')}</div>
      <p class="sr-only" aria-live="polite">${S.pin.length} / 4</p>
      <p style="text-align:center;font-size:.78rem;opacity:.75;margin-bottom:12px">${esc(t('l.timer'))} <b data-left>${S.left}</b>s</p>
      <div class="keys">${[1, 2, 3, 4, 5, 6, 7, 8, 9].map((n) => `<button type="button" data-key="${n}">${n}</button>`).join('')}
        <button type="button" data-key="del" style="font-size:.8rem">${esc(t('l.del'))}</button><button type="button" data-key="0">0</button><span></span></div>`,
    waiting: () => `
      <div class="pg-head" style="padding-top:2rem"><div class="pg-name">${esc(t('l.wait.t'))}</div><p style="font-size:.8rem;opacity:.7">${esc(t('l.wait.p'))}</p></div>
      <div class="pg-card" style="text-align:center"><b style="font:600 2rem var(--mono);letter-spacing:.2em" dir="ltr">${esc(S.claim)}</b></div>`,
    reward: () => `
      <div class="pg-head" style="padding-top:2.5rem">
        <p style="font:500 .7rem var(--mono);letter-spacing:.12em;text-transform:uppercase;color:var(--pac)">${esc(t('l.reward.e'))}</p>
        <div class="pg-name" style="font-size:1.4rem">${esc(t('l.reward.t'))}</div>
        <p style="font-size:.85rem;opacity:.7">${esc(t('l.reward.p'))}</p>
      </div>
      <div style="display:grid;gap:10px;margin-top:1rem">
        <button class="pg-btn" type="button" data-act="wheel">${esc(t('l.wheel'))}</button>
        <button class="pg-btn" type="button" data-act="scratch" style="background:transparent;color:var(--pfg);box-shadow:inset 0 0 0 1.5px var(--pfg)">${esc(t('l.scratch'))}</button>
      </div>`,
    wheel: () => {
      const n = PRIZES.length;
      const seg = (i) => {
        const a0 = (i / n) * Math.PI * 2 - Math.PI / 2;
        const a1 = ((i + 1) / n) * Math.PI * 2 - Math.PI / 2;
        const p = (a) => `${(95 + 92 * Math.cos(a)).toFixed(2)} ${(95 + 92 * Math.sin(a)).toFixed(2)}`;
        const mid = (a0 + a1) / 2;
        return `<path d="M95 95L${p(a0)}A92 92 0 0 1 ${p(a1)}Z" fill="${i % 2 ? '#141213' : '#d6001c'}"/>
          <text x="${(95 + 58 * Math.cos(mid)).toFixed(1)}" y="${(95 + 58 * Math.sin(mid)).toFixed(1)}" fill="#fff" font-size="9" font-weight="600" text-anchor="middle" dominant-baseline="middle" transform="rotate(${(mid * 180 / Math.PI + 90).toFixed(1)} ${(95 + 58 * Math.cos(mid)).toFixed(1)} ${(95 + 58 * Math.sin(mid)).toFixed(1)})">${PRIZES[i].none ? '♡' : `${i + 1}`}</text>`;
      };
      return `
        <div class="pg-head"><div class="pg-name">${esc(t('l.wheel'))}</div></div>
        <div class="wheel"><span class="wheel__ptr" aria-hidden="true"></span>
          <svg viewBox="0 0 190 190" aria-hidden="true"><g data-wheel style="transform-origin:95px 95px">${PRIZES.map((_, i) => seg(i)).join('')}<circle cx="95" cy="95" r="14" fill="#fff"/></g></svg>
        </div>`;
    },
    scratch: () => `
      <div class="pg-head"><div class="pg-name">${esc(t('l.scratch'))}</div><p style="font-size:.8rem;opacity:.7">${esc(t('l.scratchhint'))}</p></div>
      <div class="scratch"><b style="font-size:1rem;text-align:center;padding:0 1rem">${esc(t(S.prize.key))}</b><canvas data-scratch aria-label="${esc(t('l.scratchhint'))}"></canvas></div>`,
    result: () => `
      <div class="pg-head" style="padding-top:2.5rem">
        <p style="font:500 .7rem var(--mono);letter-spacing:.12em;text-transform:uppercase;color:var(--pac)">${esc(t('l.result.e'))}</p>
        <div class="pg-name" style="font-size:1.35rem">${esc(S.prize.none ? t('l.noprize') : t(S.prize.key))}</div>
      </div>
      ${S.prize.none
        ? `<p style="text-align:center;font-size:.85rem;opacity:.7">${esc(t('l.nocode'))}</p>`
        : `<div class="pg-card" style="text-align:center"><b style="font:600 1.6rem var(--mono);letter-spacing:.08em">${esc(S.code)}</b><p style="font-size:.8rem;opacity:.7">${esc(t('l.codehint'))}</p></div>`}
      <p style="margin-top:14px"><button class="pg-btn" type="button" data-act="new">${esc(t('l.new'))}</button></p>`,
  };

  function render() {
    screen.innerHTML = views[S.view]();
    const fresh = $('[data-fresh]', screen);
    if (fresh && !reduced()) animate(fresh, { scale: [1.6, 1], opacity: [0, 1] }, { type: 'spring', stiffness: 380, damping: 16 });
    S.fresh = -1;
    if (S.view === 'scratch') scratch();
  }

  const pickPrize = () => {
    // While the self-playing tour runs it shows the usual path (a prize); by hand the draw stays random.
    const touring = $('[data-panel="loyalty"]')?.dataset.touring === '1';
    const pool = PRIZES.map((p, i) => ({ ...p, i })).filter((p) => p.w > 0 && !(touring && p.none));
    const total = pool.reduce((a, p) => a + p.w, 0);
    const r = crypto.getRandomValues(new Uint32Array(1))[0] / 2 ** 32 * total;
    let acc = 0;
    return pool.find((p) => (acc += p.w) > r) || pool[0];
  };
  const issue = () => {
    if (S.prize.none) { log.add('l.log.none'); return; }
    const abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const rnd = crypto.getRandomValues(new Uint8Array(6));
    S.code = `${abc[rnd[0] % 32]}${abc[rnd[1] % 32]}-${abc[rnd[2] % 32]}${abc[rnd[3] % 32]}${abc[rnd[4] % 32]}${abc[rnd[5] % 32]}`;
    S.codes.unshift({ code: S.code, prize: S.prize.key, done: false });
    log.add('l.log.code', { code: S.code, prize: { toString: () => t(S.prize.key) } });
    owner();
  };

  const startTimer = () => {
    clearInterval(timer);
    S.left = 45;
    timer = setInterval(() => {
      S.left -= 1;
      const el = $('[data-left]', screen);
      if (el) el.textContent = S.left;
      if (S.left <= 0) {
        clearInterval(timer);
        S.view = 'card'; S.pin = '';
        render();
        toast(screen, t('l.expired'));
      }
    }, 1000);
  };

  function scratch() {
    const c = $('[data-scratch]', screen);
    const box = c.getBoundingClientRect();
    const dpr = Math.min(2, devicePixelRatio || 1);
    c.width = box.width * dpr; c.height = box.height * dpr;
    const x = c.getContext('2d');
    x.scale(dpr, dpr);
    x.fillStyle = '#a39d97';
    x.fillRect(0, 0, box.width, box.height);
    x.fillStyle = '#141213';
    x.font = '600 12px Instrument Sans, sans-serif';
    x.textAlign = 'center';
    x.fillText(t('l.scratchhint'), box.width / 2, box.height / 2 + 4);
    x.globalCompositeOperation = 'destination-out';
    let down = false; let done = false;
    const rub = (e) => {
      if (!down || done) return;
      const r = c.getBoundingClientRect();
      x.beginPath(); x.arc(e.clientX - r.left, e.clientY - r.top, 16, 0, Math.PI * 2); x.fill();
    };
    const measure = () => {
      const d = x.getImageData(0, 0, c.width, c.height).data;
      let clear = 0;
      for (let i = 3; i < d.length; i += 32) if (d[i] === 0) clear++;
      if (clear / (d.length / 32) > 0.5 && !done) { done = true; setTimeout(() => { S.view = 'result'; issue(); render(); }, 350); }
    };
    c.addEventListener('pointerdown', (e) => { down = true; c.setPointerCapture(e.pointerId); rub(e); });
    c.addEventListener('pointermove', rub);
    c.addEventListener('pointerup', () => { down = false; measure(); });
    // keyboard users reveal with Enter or Space
    c.tabIndex = 0;
    c.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); done = true; S.view = 'result'; issue(); render(); } });
  }

  screen.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const act = b.dataset.act;
    const key = b.dataset.key;
    if (act === 'tap') {
      if (S.lastDay === S.day) { toast(screen, t('l.already')); log.add('l.log.refused'); return; }
      if (S.claim) { S.view = 'waiting'; render(); return; }
      S.view = 'pin'; S.pin = ''; render(); startTimer();
      $('[data-key="1"]', screen)?.focus();
    } else if (key) {
      if (key === 'del') S.pin = S.pin.slice(0, -1);
      else if (S.pin.length < 4) S.pin += key;
      if (S.pin.length === 4) {
        // The point waits for the cashier (owner panel → Confirm purchase).
        clearInterval(timer);
        S.claim = String(crypto.getRandomValues(new Uint16Array(1))[0] % 10000).padStart(4, '0');
        log.add('l.log.claim', { name: NAME, code: S.claim });
        S.view = 'waiting'; render(); owner();
        return;
      }
      const focusKey = key;
      render();
      $(`[data-key="${focusKey}"]`, screen)?.focus();
    } else if (act === 'wheel') {
      S.prize = pickPrize();
      S.view = 'wheel'; render();
      const g = $('[data-wheel]', screen);
      const n = PRIZES.length;
      const target = 360 * 5 - (S.prize.i + 0.5) * (360 / n);
      const done = () => { S.view = 'result'; issue(); render(); };
      if (reduced()) { done(); return; }
      gsap.to(g, { rotation: target, duration: 3.2, ease: 'power4.out', onComplete: () => setTimeout(done, 500) });
    } else if (act === 'scratch') {
      S.prize = pickPrize(); S.view = 'scratch'; render();
    } else if (act === 'new') {
      S.stamps = 0; S.view = 'card'; S.prize = null; S.code = null; render(); owner();
    }
  });

  $('[data-confirm-purchase]').addEventListener('click', () => {
    if (!S.claim) return;
    S.claim = null;
    S.stamps += 1; S.lastDay = S.day; S.fresh = S.stamps - 1;
    log.add('l.log.visit', { name: NAME, n: S.stamps });
    owner();
    if (S.stamps >= 7) { log.add('l.log.reward'); S.view = 'reward'; render(); return; }
    S.view = 'card'; render(); toast(screen, t('l.stamped'));
  });
  $('[data-next-day]').addEventListener('click', () => { S.day += 1; log.add('l.log.day'); owner(); if (S.view === 'card') render(); });
  $('[data-codes]').addEventListener('click', (e) => {
    const b = e.target.closest('[data-redeem]');
    if (!b) return;
    const c = S.codes[+b.dataset.redeem];
    c.done = true; log.add('l.log.redeemed', { code: c.code }); owner();
  });
  $('[data-reset="loyalty"]').addEventListener('click', reset);
  reset();
}

/* =================================================================== */
/* Offers & marketing                                                  */
/* =================================================================== */
const THEMES = [
  { en: 'ASTREA Base', bg: '#FFFFFF', fg: '#0A0A0A', ac: '#D6001C', serif: false, link: 'line' },
  { en: 'Ink & Gold', bg: '#231F20', fg: '#FFFFFF', ac: '#C39956', serif: false, link: 'line' },
  { en: 'Ivory Editorial', bg: '#F4EFE6', fg: '#231F20', ac: '#8A6A32', serif: true, link: 'line' },
  { en: 'Midnight', bg: '#0F1A2B', fg: '#F2F4F7', ac: '#7CC4F5', serif: false, link: 'outline' },
  { en: 'Garden', bg: '#F3F6F1', fg: '#1D3324', ac: '#2F7D4F', serif: false, link: 'block' },
  { en: 'Happy Hour', bg: '#FFF4E6', fg: '#3A1F0B', ac: '#C2410C', serif: false, link: 'block' },
  { en: 'Festive', bg: '#5B0F17', fg: '#FFF7EC', ac: '#E8B04B', serif: true, link: 'outline' },
];

function marketingDemo() {
  const screen = $('[data-screen="marketing"]');
  const phone = $('[data-mk-phone]');
  const log = logger('marketing');
  const stateEl = $('[data-mk-state]');
  const picker = $('[data-themes]');
  let S;
  let tick;
  let slideTimer;
  let paused = false;
  const name = (th) => t('theme.' + th.en);

  const reset = () => {
    S = { theme: 0, event: false, campaign: false, slide: 0, ends: 2 * 3600 - 1 };
    log.clear();
    sync();
  };

  const effective = () => (S.campaign ? THEMES[6] : S.event ? THEMES[5] : THEMES[S.theme]);

  const linkStyle = (th) => (th.link === 'block'
    ? 'background:var(--pac);color:var(--pbg)'
    : th.link === 'outline' ? 'box-shadow:inset 0 0 0 1.5px var(--pac);background:transparent' : 'background:transparent;border-bottom:1px solid color-mix(in srgb,var(--pfg) 18%,transparent);border-radius:0');

  const offers = () => {
    const list = [
      { k: 'k.offer.1', o: '18.00', n: '14.00' },
      { k: 'k.offer.2', o: '24.00', n: '12.00' },
    ];
    if (S.campaign) list.unshift({ k: 'k.offer.c', o: '30.00', n: '22.00', c: true });
    return list;
  };

  const clock = (s) => [Math.floor(s / 3600), Math.floor(s / 60) % 60, s % 60].map((v) => String(v).padStart(2, '0')).join(':');

  function render() {
    const th = effective();
    phone.style.setProperty('--pbg', th.bg);
    phone.style.setProperty('--pfg', th.fg);
    phone.style.setProperty('--pac', th.ac);
    screen.style.fontFamily = th.serif ? 'Georgia, "Times New Roman", serif' : '';
    const list = offers();
    S.slide %= list.length;
    screen.innerHTML = `
      ${S.event ? `<div class="pg-card" style="background:var(--pac);color:var(--pbg);box-shadow:none;margin-bottom:12px">
        <b>${esc(t('k.event'))}</b><span style="font-size:.78rem">${esc(t('k.event.p'))}</span>
        <span style="font:500 .78rem var(--mono)">${esc(t('k.endsin'))} <b data-clock>${clock(S.ends)}</b></span></div>` : ''}
      <div class="pg-head"><div class="pg-logo">YB</div><div class="pg-name">${esc(t('business'))}</div></div>
      <div style="display:flex;align-items:center;justify-content:space-between;margin:.25rem 0 .5rem;font-size:.8rem"><b>${esc(t('k.offers'))}</b>
        <button type="button" data-slide-pause style="font-size:.72rem;min-height:32px;padding:0 .5rem;border-radius:8px;box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--pfg) 20%,transparent)">${esc(t(paused ? 'k.play' : 'k.pause'))}</button></div>
      <div data-slides style="display:flex;gap:8px;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;margin-inline:-2px;padding:2px">
        ${list.map((o) => `<div style="flex:0 0 100%;scroll-snap-align:start;border-radius:14px;padding:14px;background:color-mix(in srgb,var(--pac) 14%,var(--pbg))">
          <b style="display:block;font-size:.95rem">${esc(t(o.k))}</b>
          <span style="font-size:.8rem;opacity:.6;text-decoration:line-through">${o.o}</span>
          <b style="font-size:1.2rem;color:var(--pac);margin-inline-start:.4rem">${o.n}</b></div>`).join('')}
      </div>
      <div style="display:flex;gap:5px;justify-content:center;margin:8px 0 14px" aria-hidden="true">${list.map((_, i) => `<i style="width:${i === S.slide ? 16 : 6}px;height:6px;border-radius:6px;background:var(--pfg);opacity:${i === S.slide ? 0.8 : 0.25};transition:width .3s"></i>`).join('')}</div>
      <div style="display:grid;gap:8px">
        ${['scr.l1', 'scr.l2', 'scr.l3', 'scr.l4'].map((k, i) => `<button type="button" data-noop style="display:flex;justify-content:space-between;align-items:center;min-height:44px;padding:0 14px;border-radius:12px;font-size:.88rem;font-weight:550;${linkStyle(th)}">${esc([t('k.instagram'), t('k.menu'), t('k.map'), t('k.review')][i] || '')}<span aria-hidden="true">›</span></button>`).join('')}
      </div>
      <p class="toast" data-toast hidden style="margin-top:10px"></p>
      <p style="text-align:center;font-size:.7rem;opacity:.55;margin-top:14px">Powered by ASTREA</p>`;
    const slides = $('[data-slides]', screen);
    slides.scrollLeft = slides.clientWidth * S.slide;
    slides.addEventListener('scroll', () => {
      const i = Math.round(Math.abs(slides.scrollLeft) / slides.clientWidth);
      if (i !== S.slide) { S.slide = i; }
    }, { passive: true });
  }

  function owner() {
    picker.innerHTML = THEMES.map((th, i) => `<button type="button" aria-pressed="${i === S.theme}" data-theme-i="${i}"><i style="background:${th.bg};box-shadow:inset 0 0 0 1px rgba(0,0,0,.12),inset -8px 0 0 ${th.ac}"></i>${esc(name(th))}</button>`).join('');
    $$('[data-mk]').forEach((b) => {
      const on = S[b.dataset.mk];
      b.classList.toggle('is-on', on);
      b.setAttribute('aria-checked', String(on));
    });
    stateEl.textContent = S.campaign ? t('k.state.campaign') : S.event ? t('k.state.event') : t('k.state.base', { theme: name(THEMES[S.theme]) });
  }

  function sync() { render(); owner(); }

  picker.addEventListener('click', (e) => {
    const b = e.target.closest('[data-theme-i]');
    if (!b) return;
    S.theme = +b.dataset.themeI;
    log.add('k.log.theme', { name: { toString: () => name(THEMES[S.theme]) } });
    sync();
  });
  $$('[data-mk]').forEach((b) => b.addEventListener('click', () => {
    const k = b.dataset.mk;
    S[k] = !S[k];
    log.add(`k.log.${k}.${S[k] ? 'on' : 'off'}`);
    sync();
  }));
  screen.addEventListener('click', (e) => {
    if (e.target.closest('[data-noop]')) toast(screen, t('k.noop'));
    if (e.target.closest('[data-slide-pause]')) { paused = !paused; render(); }
  });

  // Live countdown and self-advancing offers, only while this tab is shown.
  const panel = $('[data-panel="marketing"]');
  const run = () => {
    clearInterval(tick); clearInterval(slideTimer);
    if (panel.hidden) return;
    tick = setInterval(() => {
      if (!S.event) return;
      S.ends = Math.max(0, S.ends - 1);
      const c = $('[data-clock]', screen);
      if (c) c.textContent = clock(S.ends);
    }, 1000);
    if (reduced()) return;
    slideTimer = setInterval(() => {
      if (paused || screen.matches(':hover')) return;
      const slides = $('[data-slides]', screen);
      const n = slides?.children.length || 1;
      S.slide = (S.slide + 1) % n;
      slides?.scrollTo({ left: slides.clientWidth * S.slide, behavior: 'smooth' });
      $$('[aria-hidden="true"] > i', screen).forEach((d, i) => { d.style.width = `${i === S.slide ? 16 : 6}px`; d.style.opacity = i === S.slide ? 0.8 : 0.25; });
    }, 3500);
  };
  new MutationObserver(run).observe(panel, { attributes: true, attributeFilter: ['hidden'] });
  $('[data-reset="marketing"]').addEventListener('click', reset);
  reset();
  run();
}

/* =================================================================== */
/* Reviews & engagement                                                */
/* =================================================================== */
function engagementDemo() {
  const screen = $('[data-screen="engagement"]');
  const log = logger('engagement');
  const winnerBox = $('[data-winner]');
  let S;
  const seed = () => [
    { name: 'Karim', phone: '70111222' },
    { name: 'Maya', phone: '70333444' },
    { name: 'Yousef', phone: '70555666' },
  ];
  const reset = () => {
    S = { view: 'home', rating: 0, answers: [], answered: false, entries: seed(), you: null, tried: [], winner: null, closed: false, errors: {} };
    winnerBox.hidden = true;
    log.clear();
    render(); owner();
  };

  const card = (eyebrow, title, text, act, label) => `
    <div class="pg-card" style="margin-bottom:10px">
      ${eyebrow ? `<span style="font:500 .65rem var(--mono);letter-spacing:.12em;text-transform:uppercase;color:var(--pac)">${esc(eyebrow)}</span>` : ''}
      <b style="font-size:.95rem">${esc(title)}</b>
      <span style="font-size:.78rem;opacity:.7">${esc(text)}</span>
      <button class="pg-btn" type="button" data-act="${act}">${esc(label)}</button>
    </div>`;

  const field = (id, label, type, val, err) => `
    <label for="${id}" style="display:block;font-size:.8rem;font-weight:550;margin:.6rem 0 .3rem">${esc(label)}</label>
    <input id="${id}" name="${id}" type="${type}" value="${esc(val || '')}" ${type === 'tel' ? 'inputmode="tel" autocomplete="off"' : 'autocomplete="off"'} aria-invalid="${err ? 'true' : 'false'}" ${err ? `aria-describedby="${id}-err"` : ''}
      style="width:100%;min-height:44px;border-radius:10px;border:1px solid ${err ? '#a3261f' : 'color-mix(in srgb,var(--pfg) 20%,transparent)'};padding:0 12px;background:transparent">
    ${err ? `<p id="${id}-err" style="color:#a3261f;font-size:.75rem;margin-top:.25rem">${esc(err)}</p>` : ''}`;

  const views = {
    home: () => `
      <div class="pg-head"><div class="pg-logo">YB</div><div class="pg-name">${esc(t('business'))}</div><span style="font-size:.75rem;opacity:.6">${esc(t('e.feedback'))}</span></div>
      ${card('', t('e.review.t'), t('e.review.p'), 'review', t('e.open'))}
      ${card('', t('e.survey.t'), t('e.survey.p'), 'survey', t('e.open'))}
      ${card(t('e.draw.e'), t('e.draw.t'), t('e.draw.p'), 'draw', t('e.open'))}
      <p class="toast" data-toast hidden></p>`,
    survey: () => (S.answered
      ? `<div class="pg-head" style="padding-top:3rem"><div class="pg-name">${esc(t('e.already'))}</div></div><p><button class="pg-btn" type="button" data-act="home">${esc(t('e.back'))}</button></p>`
      : `<div class="pg-head"><div class="pg-name">${esc(t('e.q'))}</div><p style="font-size:.78rem;opacity:.7">${esc(t('e.intro'))}</p></div>
        <fieldset style="border:0" ${S.errors.rating ? 'aria-describedby="rate-err"' : ''}>
          <legend class="sr-only">${esc(t('e.q'))}</legend>
          <div class="rating">${[1, 2, 3, 4, 5].map((n) => `<button type="button" aria-pressed="${S.rating === n}" data-rate="${n}">${n}</button>`).join('')}</div>
          <div style="display:flex;justify-content:space-between;font-size:.7rem;opacity:.6;margin-top:.3rem"><span>${esc(t('e.low'))}</span><span>${esc(t('e.high'))}</span></div>
          ${S.errors.rating ? `<p id="rate-err" style="color:#a3261f;font-size:.75rem;margin-top:.3rem">${esc(t('e.required'))}</p>` : ''}
        </fieldset>
        <label for="e-comment" style="display:block;font-size:.8rem;font-weight:550;margin:.9rem 0 .3rem">${esc(t('e.comment'))} <span style="opacity:.6;font-weight:400">${esc(t('e.optional'))}</span></label>
        <textarea id="e-comment" rows="3" style="width:100%;border-radius:10px;border:1px solid color-mix(in srgb,var(--pfg) 20%,transparent);padding:10px 12px;background:transparent;resize:none"></textarea>
        <p style="margin-top:12px"><button class="pg-btn" type="button" data-act="send">${esc(t('e.send'))}</button></p>
        <p style="font-size:.7rem;opacity:.6;margin-top:.6rem">${esc(t('e.private'))}</p>`),
    thanks: () => `<div class="pg-head" style="padding-top:3rem"><div style="width:52px;height:52px;border-radius:50%;background:var(--pac);color:var(--pbg);display:grid;place-items:center">${check.replace('<svg', '<svg width="24" height="24"')}</div><div class="pg-name">${esc(t('e.thanks'))}</div></div><p><button class="pg-btn" type="button" data-act="home">${esc(t('e.back'))}</button></p>`,
    draw: () => (S.closed
      ? `<div class="pg-head" style="padding-top:3rem"><div class="pg-name">${esc(t('e.closed'))}</div></div><p><button class="pg-btn" type="button" data-act="home">${esc(t('e.back'))}</button></p>`
      : S.you
        ? `<div class="pg-head" style="padding-top:3rem"><div class="pg-name">${esc(t('e.joined'))}</div></div><p><button class="pg-btn" type="button" data-act="home">${esc(t('e.back'))}</button></p>`
        : `<div class="pg-head"><span style="font:500 .65rem var(--mono);letter-spacing:.12em;text-transform:uppercase;color:var(--pac)">${esc(t('e.draw.e'))}</span><div class="pg-name">${esc(t('e.prize'))}: ${esc(t('e.prize.v'))}</div></div>
          <form data-drawform novalidate>
            ${field('d-name', t('e.name'), 'text', S.form?.name, S.errors.name)}
            ${field('d-phone', t('e.phone'), 'tel', S.form?.phone, S.errors.phone)}
            <label style="display:flex;gap:.5rem;align-items:flex-start;font-size:.72rem;margin-top:.8rem;line-height:1.4">
              <input type="checkbox" id="d-consent" ${S.form?.consent ? 'checked' : ''} style="width:20px;height:20px;flex:none;margin-top:2px" ${S.errors.consent ? 'aria-describedby="d-consent-err" aria-invalid="true"' : ''}>
              <span>${esc(t('e.consent', { business: t('business'), n: document.documentElement.dataset.retention || 12 }))}</span></label>
            ${S.errors.consent ? `<p id="d-consent-err" style="color:#a3261f;font-size:.75rem;margin-top:.25rem">${esc(S.errors.consent)}</p>` : ''}
            ${S.errors.dup ? `<p style="color:#a3261f;font-size:.75rem;margin-top:.5rem">${esc(S.errors.dup)}</p>` : ''}
            <p style="margin-top:12px"><button class="pg-btn" type="submit">${esc(t('e.join'))}</button></p>
            <p style="font-size:.68rem;opacity:.6;margin-top:.6rem">${esc(t('e.rules'))}</p>
          </form>`),
  };

  function render() {
    screen.innerHTML = views[S.view]();
    screen.scrollTop = 0;
  }

  function owner() {
    $('[data-e="answers"]').textContent = S.answers.length;
    $('[data-e="avg"]').textContent = S.answers.length ? (S.answers.reduce((a, b) => a + b, 0) / S.answers.length).toFixed(1) : '–';
    $('[data-e="entries"]').textContent = S.entries.length;
    $('[data-pick]').disabled = S.closed;
    if (!S.winner && !S.closed) { winnerBox.hidden = true; return; }
    winnerBox.hidden = false;
    const w = S.winner;
    winnerBox.innerHTML = S.closed
      ? `<b>${esc(t('e.confirmed'))}:</b> ${esc(w.name)}${w === S.you ? ` ${esc(t('e.you'))}` : ''}`
      : w
        ? `<p>${esc(t('e.picked'))}</p><p style="font-size:1.1rem;font-weight:600;margin:.3rem 0">${esc(w.name)}${w === S.you ? ` ${esc(t('e.you'))}` : ''}</p>
           <div class="btn-row"><button class="btn btn--sm" type="button" data-w="confirm">${esc(t('e.confirm'))}</button><button class="btn btn--sm btn--ghost" type="button" data-w="again">${esc(t('e.again'))}</button></div>`
        : `<p>${esc(t('e.none'))}</p>`;
  }

  const pick = () => {
    const left = S.entries.filter((e) => !S.tried.includes(e));
    if (!left.length) { S.winner = null; winnerBox.hidden = false; winnerBox.textContent = t('e.none'); return; }
    const i = crypto.getRandomValues(new Uint32Array(1))[0] % left.length;
    S.winner = left[i];
    S.tried.push(S.winner);
    owner();
  };

  screen.addEventListener('click', (e) => {
    const b = e.target.closest('button');
    if (!b) return;
    const act = b.dataset.act;
    if (b.dataset.rate) { S.rating = +b.dataset.rate; S.errors = {}; const c = $('#e-comment', screen)?.value; render(); if (c) $('#e-comment', screen).value = c; $(`[data-rate="${S.rating}"]`, screen)?.focus(); return; }
    if (act === 'review') toast(screen, t('e.review.toast'));
    else if (act === 'survey' || act === 'draw' || act === 'home') { S.view = act; S.errors = {}; render(); }
    else if (act === 'send') {
      if (!S.rating) { S.errors = { rating: true }; render(); return; }
      S.answers.push(S.rating); S.answered = true;
      log.add('e.log.survey', { rating: S.rating });
      S.rating = 0; S.view = 'thanks'; render(); owner();
    }
  });
  screen.addEventListener('submit', (e) => {
    e.preventDefault();
    const f = e.target;
    const name = f.querySelector('#d-name').value.trim();
    const phone = f.querySelector('#d-phone').value.replace(/[\s\-()+]/g, '');
    const consent = f.querySelector('#d-consent').checked;
    S.form = { name, phone: f.querySelector('#d-phone').value, consent };
    const errors = {};
    if (!name) errors.name = t('e.err.name');
    if (!/^\d{7,15}$/.test(phone)) errors.phone = t('e.err.phone');
    if (!consent) errors.consent = t('e.err.consent');
    if (!errors.phone && S.entries.some((x) => x.phone === phone)) errors.dup = t('e.dup');
    S.errors = errors;
    if (Object.keys(errors).length) { render(); $('[aria-invalid="true"]', screen)?.focus(); return; }
    S.you = { name, phone };
    S.entries.push(S.you);
    log.add('e.log.entry', { name });
    S.form = null;
    render(); owner();
  });

  $('[data-pick]').addEventListener('click', () => {
    if (S.closed) return;
    S.tried = [];
    pick();
    if (S.winner) log.add('e.log.pick', { n: S.entries.length });
  });
  winnerBox.addEventListener('click', (e) => {
    const b = e.target.closest('[data-w]');
    if (!b) return;
    if (b.dataset.w === 'confirm') { S.closed = true; log.add('e.log.confirm', { name: S.winner.name }); }
    else { log.add('e.log.again', { name: S.winner.name }); pick(); }
    owner();
  });
  $('[data-reset="engagement"]').addEventListener('click', reset);
  reset();
}

export function initDemos() {
  initTabs($('[data-tabs]'));
  // Embedded in the owner dashboard only one demo is on the page; start just the ones present.
  if ($('[data-demo="essential"]')) essentialDemo();
  if ($('[data-demo="loyalty"]')) loyaltyDemo();
  if ($('[data-demo="marketing"]')) marketingDemo();
  if ($('[data-demo="engagement"]')) engagementDemo();
  initTours();
}
