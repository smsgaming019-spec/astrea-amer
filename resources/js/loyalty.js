/**
 * Loyalty screens: PIN pad, token countdown, optional location, the wheel and the scratch card.
 * The prize is decided by the server; these animations only show the answer.
 */
import { connectCard } from './card-frame';
import './push';

const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

// PIN dots + on-screen pad
document.querySelectorAll('[data-pin]').forEach((box) => {
    const input = box.querySelector('input');
    const dots = box.querySelectorAll('.pin-dots i');
    const paint = () => dots.forEach((d, i) => d.classList.toggle('on', i < input.value.length));
    input.addEventListener('input', () => { input.value = input.value.replace(/\D/g, '').slice(0, 4); paint(); });
    const pad = document.querySelector(`[data-pad="${input.name}"]`);
    pad?.addEventListener('click', (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        if (b.hasAttribute('data-back')) input.value = input.value.slice(0, -1);
        else if (input.value.length < 4) input.value += b.dataset.digit;
        paint();
    });
});

// Busy state (no double submits)
document.querySelectorAll('form[data-busy-label]').forEach((f) => f.addEventListener('submit', () => {
    const b = f.querySelector('button[type=submit]');
    if (b) { b.disabled = true; b.textContent = f.dataset.busyLabel; }
}));

// Countdown of the temporary tap
const timer = document.querySelector('[data-expires]');
if (timer) {
    let left = parseInt(timer.dataset.expires, 10);
    const out = timer.querySelector('[data-seconds]');
    const tick = setInterval(() => {
        left -= 1;
        out.textContent = Math.max(0, left);
        if (left <= 0) { clearInterval(tick); timer.classList.add('is-out'); }
    }, 1000);
}

// Optional location (only if the business switched it on). Never the only proof.
const geoForm = document.querySelector('form[data-geo="1"]');
if (geoForm && navigator.geolocation) {
    navigator.geolocation.getCurrentPosition((p) => {
        geoForm.lat.value = p.coords.latitude;
        geoForm.lng.value = p.coords.longitude;
        geoForm.accuracy.value = Math.round(p.coords.accuracy);
    }, () => {}, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
}

// Games
const game = document.querySelector('[data-game]');
if (game) {
    const token = document.querySelector('input[name=_token]')?.value;
    const result = game.querySelector('[data-result]');
    const showResult = (data) => {
        result.hidden = false;
        result.querySelector('[data-prize]').textContent = data.prize;
        if (data.code) {
            result.querySelector('[data-code]').textContent = data.code;
            result.querySelector('[data-code]').hidden = false;
            result.querySelector('[data-code-hint]').hidden = false;
        }
    };
    const ask = async (g) => {
        const r = await fetch(game.dataset.url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ game: g }),
        });
        const data = await r.json();
        if (!r.ok) throw new Error(data.message || game.dataset.error);
        return data;
    };

    game.querySelectorAll('[data-choose]').forEach((btn) => btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const g = btn.dataset.choose;
        game.querySelector('[data-choices]').hidden = true;
        let data;
        try { data = await ask(g); } catch (err) { alert(err.message); location.reload(); return; }

        if (g === 'wheel') {
            const wrap = game.querySelector('[data-wheel]');
            wrap.hidden = false;
            const disc = wrap.querySelector('[data-wheel-disc]');
            const seg = disc.querySelector(`[data-seg="${data.prize_id}"]`);
            const n = disc.querySelectorAll('[data-seg]').length;
            const i = seg ? parseInt(seg.dataset.index, 10) : 0;
            const target = 360 * 6 - (i + 0.5) * (360 / n) + (Math.random() - 0.5) * (300 / n);
            requestAnimationFrame(() => { disc.style.transform = `rotate(${target}deg)`; });
            setTimeout(() => showResult(data), reduced ? 0 : 4800);
        } else {
            const wrap = game.querySelector('[data-scratch]');
            wrap.hidden = false;
            wrap.querySelector('[data-scratch-prize]').textContent = data.prize;
            const c = wrap.querySelector('[data-scratch-cover]');
            if (reduced) { c.remove(); showResult(data); return; }
            const ctx = c.getContext('2d');
            const fit = () => { c.width = c.offsetWidth; c.height = c.offsetHeight; ctx.fillStyle = getComputedStyle(document.documentElement).getPropertyValue('--ac') || '#888'; ctx.fillRect(0, 0, c.width, c.height); };
            fit();
            ctx.globalCompositeOperation = 'destination-out';
            let done = false;
            const scratch = (x, y) => { ctx.beginPath(); ctx.arc(x, y, 22, 0, Math.PI * 2); ctx.fill(); };
            const check = () => {
                if (done) return;
                const px = ctx.getImageData(0, 0, c.width, c.height).data;
                let clear = 0;
                for (let k = 3; k < px.length; k += 64) if (px[k] === 0) clear++;
                if (clear / (px.length / 64) > 0.45) { done = true; c.style.transition = 'opacity .5s'; c.style.opacity = 0; setTimeout(() => { c.remove(); showResult(data); }, 500); }
            };
            const pos = (e) => { const r = c.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
            let down = false;
            c.addEventListener('pointerdown', (e) => { down = true; c.setPointerCapture(e.pointerId); scratch(...pos(e)); });
            c.addEventListener('pointermove', (e) => { if (down) scratch(...pos(e)); });
            c.addEventListener('pointerup', () => { down = false; check(); });
        }
    }));
}

// Waiting for the cashier: ask every 5 s whether the purchase was decided, then show the result.
const poll = document.querySelector('[data-claim-poll]');
if (poll) {
    let tries = 0;
    const check = async () => {
        tries += 1;
        try {
            const r = await fetch(poll.dataset.claimPoll, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (r.ok) {
                const { state } = await r.json();
                if (state !== 'pending') { location.replace(poll.dataset.reload); return; }
            }
        } catch (e) { /* offline for a moment: try again */ }
        if (tries < 200) setTimeout(check, 5000);
    };
    setTimeout(check, 5000);
}

// A card design uploaded by the Super Admin.
document.querySelectorAll('.lc-frame').forEach((f) => connectCard(f));

// Press a stamp to read its day.
const stampInfo = document.querySelector('[data-stamp-info]');
if (stampInfo) document.querySelectorAll('[data-stamp]').forEach((b) => b.addEventListener('click', () => {
    stampInfo.textContent = b.dataset.stamp;
    if (!reduced) b.animate([{ transform: 'scale(.86)' }, { transform: 'scale(1.06)' }, { transform: 'none' }], { duration: 320, easing: 'ease-out' });
}));
