/** Offers on this phone: ask once, register, and turn off. Runs only on the customer's own card. */
const box = document.querySelector('[data-push]');
if (box) {
    const url = box.dataset.push;
    const asked = `astrea-offers-${box.dataset.scope}`;
    const store = { get: () => { try { return localStorage.getItem(asked); } catch { return null; } }, set: (v) => { try { localStorage.setItem(asked, v); } catch { /* private mode */ } } };
    const show = (name) => { box.hidden = !name; box.querySelectorAll('[data-push-view]').forEach((v) => { v.hidden = v.dataset.pushView !== name; }); };
    const fail = (on) => { const e = box.querySelector('[data-push-error]'); e.textContent = on ? box.dataset.failed : ''; e.hidden = !on; };
    const call = async (method, body) => {
        const r = await fetch(url, { method, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': box.dataset.csrf }, body: JSON.stringify(body) });
        if (!r.ok) throw new Error(String(r.status));
    };
    const key = () => Uint8Array.from(atob(box.dataset.key.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
    const register = () => navigator.serviceWorker.register('/loyalty-sw.js', { scope: box.dataset.scope });
    const current = async () => { const r = await navigator.serviceWorker.getRegistration(box.dataset.scope); return r && new URL(r.scope).pathname === box.dataset.scope ? r.pushManager.getSubscription() : null; };

    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    const iphone = /iPhone|iPad|iPod/.test(navigator.userAgent) && !navigator.standalone;

    const start = async () => {
        if (!supported) { show(iphone && store.get() !== 'no' ? 'iphone' : null); return; }
        if (Notification.permission === 'denied') { show(store.get() ? 'blocked' : null); return; }
        const sub = await current();
        if (sub && Notification.permission === 'granted') {
            show('on');
            call('POST', sub.toJSON()).catch(() => {}); // keeps the address right when another customer uses this phone
            return;
        }
        show(store.get() ? 'off' : 'ask');
    };
    const yes = async (e) => {
        const b = e.currentTarget;
        const label = b.textContent;
        b.disabled = true; b.textContent = box.dataset.wait; fail(false);
        try {
            const answer = await Notification.requestPermission();
            store.set(answer === 'granted' ? 'yes' : 'no');
            if (answer !== 'granted') { show(answer === 'denied' ? 'blocked' : 'off'); return; }
            await register();
            const reg = await navigator.serviceWorker.ready;
            // The first time, the phone may need a few seconds to reach Google or Apple.
            const sub = await Promise.race([reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key() }), new Promise((_, no) => { setTimeout(() => no(new Error('timeout')), 40000); })]);
            await call('POST', sub.toJSON());
            show('on');
        } catch { fail(true); } finally { b.disabled = false; b.textContent = label; }
    };
    const stop = async () => {
        fail(false);
        try {
            const sub = await current();
            if (sub) { await call('DELETE', { endpoint: sub.endpoint }); await sub.unsubscribe(); }
            store.set('no'); show('off');
        } catch { fail(true); }
    };
    box.querySelectorAll('[data-push-yes]').forEach((b) => b.addEventListener('click', yes));
    box.querySelectorAll('[data-push-no]').forEach((b) => b.addEventListener('click', () => { store.set('no'); show(supported ? 'off' : null); }));
    box.querySelector('[data-push-stop]').addEventListener('click', stop);
    start().catch(() => show(null));
}
