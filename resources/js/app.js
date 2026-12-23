/*
 * ASTREA admin behaviour (no framework needed):
 * 1. Loading state: submit buttons disable and show "please wait" (also blocks double submits).
 * 2. Confirmation: any form with data-confirm opens a dialog before sending.
 */
const dialog = document.getElementById('confirm-dialog');

function setLoading(form) {
    // The official logo tile breathes softly while the request is on its way (see .brand-mark in CSS).
    document.documentElement.dataset.busy = '1';
    form.querySelectorAll('button[type=submit]').forEach((b) => {
        b.disabled = true;
        b.dataset.label = b.textContent;
        b.textContent = document.documentElement.dataset.loading || '…';
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.method === 'dialog') return;

    if (form.dataset.confirm && form.dataset.confirmed !== '1' && dialog) {
        event.preventDefault();
        dialog.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
        dialog.returnValue = '';
        dialog.showModal();
        dialog.addEventListener('close', function onClose() {
            dialog.removeEventListener('close', onClose);
            if (dialog.returnValue === 'yes') {
                form.dataset.confirmed = '1';
                setLoading(form);
                form.submit();
            }
        });
        return;
    }

    setLoading(form);
});

// Restore buttons when navigating back to a cached page.
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    delete document.documentElement.dataset.busy;
    document.querySelectorAll('button[data-label]').forEach((b) => {
        b.disabled = false;
        b.textContent = b.dataset.label;
    });
});

// 3. Reorder rows (page links): "move up / move down" buttons swap the row with its neighbour.
//    Form fields are sent in page order, so the new order is what gets saved.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-move]');
    if (!button) return;
    const row = button.closest('[data-row]');
    const sibling = button.dataset.move === 'up' ? row?.previousElementSibling : row?.nextElementSibling;
    if (!row || !sibling) return;
    button.dataset.move === 'up' ? sibling.before(row) : sibling.after(row);
    button.focus();
});

// 4. Monthly draw wheel. The server already picked the winner; this turns the wheel so the winner's segment
//    stops under the pin, then reveals the name. Without motion (or JS) the result is simply shown.
document.querySelectorAll('[data-wheel]').forEach((wheel) => {
    const count = Number(wheel.dataset.count);
    const index = Number(wheel.dataset.index);
    const final = -(360 / count) * (index + 0.5);
    const section = wheel.closest('[data-draw]');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!section?.hasAttribute('data-spin') || reduce) {
        wheel.style.setProperty('--turn', `${final}deg`);
        return;
    }
    section.classList.add('is-waiting');
    wheel.style.setProperty('--turn', '0deg');
    requestAnimationFrame(() => requestAnimationFrame(() => {
        wheel.classList.add('is-spinning');
        wheel.style.setProperty('--turn', `${final - 360 * 6}deg`);
    }));
    const reveal = () => section.classList.remove('is-waiting');
    wheel.addEventListener('transitionend', reveal, { once: true });
    setTimeout(reveal, 5200);
});

// 5. Owner → Bundles: "Try demo" opens the website's sample-data demo in a dialog. The frame loads
//    only when asked, and is emptied on close so every opening starts fresh.
const demoDialog = document.querySelector('[data-demo-dialog]');
if (demoDialog) {
    const frame = demoDialog.querySelector('[data-demo-frame]');
    const loading = demoDialog.querySelector('[data-demo-loading]');
    frame.addEventListener('load', () => { if (frame.src) loading.hidden = true; });
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-demo-open]');
        if (!button) return;
        const key = button.dataset.demoOpen;
        demoDialog.querySelector('[data-demo-title]').textContent = button.dataset.demoName || '';
        loading.hidden = false;
        const url = new URL(frame.dataset.srcBase, location.href);
        url.searchParams.set('embed', key);
        if (frame.dataset.lang === 'ar') url.searchParams.set('lang', 'ar');
        if (button.dataset.demoTour) url.searchParams.set('tour', '1');
        frame.src = url.toString();
        demoDialog.showModal();
        demoDialog.opener = button;
    });
    demoDialog.addEventListener('close', () => {
        frame.removeAttribute('src');
        demoDialog.opener?.focus();
    });
    // Clicking the dimmed backdrop closes it too.
    demoDialog.addEventListener('click', (e) => { if (e.target === demoDialog) demoDialog.close(); });
}

// 6. Owner navigation on phones: keep the current section in view inside the sideways-scrolling bar.
document.querySelector('[data-owner-nav] [aria-current="page"]')?.scrollIntoView({ block: 'nearest', inline: 'center' });

// 7. Copy link buttons (Super Admin): copy the exact URL, confirm in place for two seconds.
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;
    const text = button.dataset.copy;
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        const field = Object.assign(document.createElement('textarea'), { value: text });
        document.body.append(field); field.select(); document.execCommand('copy'); field.remove();
    }
    const label = button.dataset.label ?? button.textContent;
    button.dataset.label = label;
    button.textContent = button.dataset.copied || '✓';
    setTimeout(() => { button.textContent = label; }, 2000);
});

// 8. Super Admin navigation on phones: the Menu button opens the section list as an overlay menu
//    (night dashboard); Escape, the close button or a tap outside closes it and focus returns to Menu.
(() => {
    const button = document.querySelector('[data-nav-toggle]');
    if (!button) return;
    const nav = document.getElementById(button.getAttribute('aria-controls'));
    const root = document.documentElement;
    const set = (open) => {
        button.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('hidden', !open);
        root.classList.toggle('nav-open', open);
        if (open) {
            nav.querySelectorAll('li, .nav-close').forEach((el, i) => el.style.setProperty('--i', i));
            nav.querySelector('.chrome-link.is-on, .chrome-link')?.focus({ preventScroll: true });
        } else if (nav.contains(document.activeElement) || document.activeElement === document.body) {
            button.focus({ preventScroll: true });
        }
    };
    button.addEventListener('click', () => set(button.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('click', (e) => { if (e.target.closest('[data-nav-close]')) set(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && root.classList.contains('nav-open')) set(false); });
    matchMedia('(min-width: 1024px)').addEventListener('change', (m) => { if (m.matches) set(false); });
})();

/*
 * Plain dialogs: [data-open-dialog="id"] opens <dialog id>, [data-close-dialog] closes it.
 * A dialog marked data-open-on-load opens at once (it came back with validation errors).
 */
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-dialog]');
    if (opener) {
        const d = document.getElementById(opener.dataset.openDialog);
        if (d && !d.open) { d.showModal(); d.opener = opener; }
        return;
    }
    const closer = event.target.closest('[data-close-dialog]');
    if (closer) closer.closest('dialog')?.close();
});
document.querySelectorAll('dialog[data-open-on-load]').forEach((d) => d.showModal());
document.querySelectorAll('dialog.plan-dialog').forEach((d) => {
    d.addEventListener('close', () => d.opener?.focus());
    d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
});

/*
 * Plan watch: while a request waits, check every 20 s whether ASTREA decided. On a change, show a
 * note with a button to reload — never a forced reload, so unsaved work on the page is kept.
 */
const planWatch = document.querySelector('[data-plan-watch]');
if (planWatch && planWatch.dataset.requestStatus === 'pending') {
    const startPlan = planWatch.dataset.planKey || '';
    const timer = setInterval(async () => {
        if (document.hidden) return;
        try {
            const res = await fetch(planWatch.dataset.planWatch, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const s = await res.json();
            if (s.request_status === 'pending') return;
            clearInterval(timer);
            const approved = (s.plan || '') !== startPlan;
            const note = document.createElement('div');
            note.className = 'flash flash-success plan-changed';
            note.setAttribute('role', 'status');
            note.innerHTML = approved
                ? `<svg class="lockcheck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><g class="lc-lock"><rect x="5" y="10.5" width="14" height="10" rx="2"/><path class="lc-shackle" d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></g><path class="lc-check" d="m5 12.5 4.5 4.5L19 7.5"/></svg><span></span><button type="button" class="btn btn-sm"></button>`
                : `<span class="plan-changed__mark" aria-hidden="true"></span><span></span><button type="button" class="btn btn-sm"></button>`;
            note.querySelector('span:nth-child(2)').textContent = approved ? planWatch.dataset.approvedText : planWatch.dataset.rejectedText;
            note.querySelector('button').textContent = planWatch.dataset.reloadText;
            note.querySelector('button').addEventListener('click', () => window.location.reload());
            if (approved) note.classList.add('is-approved');
            planWatch.before(note);
            if (approved) lockToCheck(note.querySelector('.lockcheck'));
        } catch { /* offline: try again next time */ }
    }, 20000);
}

// 4. Cashier: refresh the waiting purchases every 6 s (paused while a request or a dialog is open).
const claimsBox = document.querySelector('[data-claims-live]');
if (claimsBox) {
    // Staff phone page: say it when a new request arrives (sound and vibration where the phone allows it).
    const alerts = claimsBox.hasAttribute('data-claims-alert');
    const ids = () => [...claimsBox.querySelectorAll('[data-claim]')].map((c) => c.dataset.claim);
    let known = new Set(ids());
    const title = document.title;
    const count = () => { if (alerts) document.title = ids().length ? `(${ids().length}) ${title}` : title; };
    let audio;
    if (alerts) document.addEventListener('pointerdown', () => { audio ??= new AudioContext(); audio.resume(); });
    const chime = () => {
        navigator.vibrate?.(200);
        if (audio?.state !== 'running') return;
        const o = audio.createOscillator(), g = audio.createGain();
        o.frequency.value = 880;
        g.gain.setValueAtTime(0.2, audio.currentTime);
        g.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + 0.5);
        o.connect(g).connect(audio.destination);
        o.start(); o.stop(audio.currentTime + 0.5);
    };
    const offline = document.querySelector('[data-offline]');
    count();
    const refresh = async () => {
        if (!document.hidden && !document.documentElement.dataset.busy && !dialog?.open) {
            try {
                const r = await fetch(claimsBox.dataset.claimsLive, { headers: { Accept: 'text/html' }, cache: 'no-store' });
                if (r.redirected || r.status === 401) { location.reload(); return; } // signed out
                if (r.ok) {
                    claimsBox.innerHTML = await r.text();
                    if (alerts && ids().some((i) => !known.has(i))) chime();
                    known = new Set(ids());
                    count();
                }
                if (offline) offline.hidden = r.ok;
            } catch (e) { if (offline) offline.hidden = false; }
        }
        setTimeout(refresh, alerts ? 4000 : 6000);
    };
    setTimeout(refresh, 6000);
}

/*
 * Part 6 motion. GSAP loads only when the visitor allows motion and the page has something to move.
 * Lock → check: shown only after the server confirmed the approval (plan watch above).
 */
const motionOn = document.documentElement.classList.contains('motion');
if (motionOn && document.querySelector('[data-reveal-group], [data-illus], main details')) import('./motion.js');

async function lockToCheck(svg) {
    if (!svg) return;
    const check = svg.querySelector('.lc-check');
    if (!motionOn) { svg.querySelector('.lc-lock').style.display = 'none'; return; }
    const { gsap } = await import('gsap');
    const len = check.getTotalLength();
    gsap.set(check, { strokeDasharray: len, strokeDashoffset: len });
    gsap.timeline()
        .to(svg.querySelector('.lc-shackle'), { y: -3, duration: 0.25, ease: 'power2.out' })
        .to(svg.querySelector('.lc-lock'), { opacity: 0, scale: 0.6, svgOrigin: '12 15', duration: 0.25, ease: 'power2.in' })
        .to(check, { strokeDashoffset: 0, duration: 0.4, ease: 'power2.out' }, '-=0.05');
}
// 9. Print the QR code: a clean page with the business name, the code and "Scan me", then the print dialog.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-print-qr]');
    if (!button) return;
    const win = window.open('', '_blank', 'width=520,height=640');
    if (!win) { window.open(button.dataset.printQr, '_blank', 'noopener'); return; }
    const doc = win.document;
    doc.title = button.dataset.printTitle || 'QR';
    const style = doc.createElement('style');
    style.textContent = 'body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,sans-serif;color:#231f20;text-align:center}h1{font-size:20px;margin:0 0 16px;font-weight:600}img{width:300px;height:300px;image-rendering:pixelated}p{margin:14px 0 0;letter-spacing:.3em;text-transform:uppercase;font-weight:600;font-size:14px}';
    doc.head.append(style);
    const box = doc.createElement('div');
    const h1 = doc.createElement('h1'); h1.textContent = button.dataset.printTitle || '';
    const img = doc.createElement('img'); img.alt = 'QR'; img.src = button.dataset.printQr;
    const cap = doc.createElement('p'); cap.textContent = button.dataset.printCaption || '';
    box.append(h1, img, cap); doc.body.append(box);
    img.addEventListener('load', () => { win.focus(); win.print(); }, { once: true });
});

// 10. Show / hide a password field (owner password on Add New Website).
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-pw-toggle]');
    if (!btn) return;
    const input = document.getElementById(btn.getAttribute('aria-controls'));
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', String(show));
    btn.textContent = show ? btn.dataset.hide : btn.dataset.show;
});
