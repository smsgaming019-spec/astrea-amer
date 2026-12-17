/**
 * Interactive bundle demos. Everything happens in this browser tab with fixed sample data:
 * no request is sent, nothing is stored, refreshing starts over.
 * One strong motion per demo (stamp press / theme cross-fade / wheel spin); reduced motion is respected.
 */
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const root = document.querySelector('[data-demo]');
const payload = JSON.parse(document.getElementById('demo-data')?.textContent || 'null');

if (root && payload) {
    const { data, i18n, rtl } = payload;
    const phone = root.querySelector('[data-phone]');
    const $ = (sel, el = root) => el.querySelector(sel);
    const $$ = (sel, el = root) => [...el.querySelectorAll(sel)];
    const t = (key, vars = {}) => Object.entries(vars).reduce((s, [k, v]) => s.replaceAll(`:${k}`, v), i18n[key] ?? key);
    const random = (n) => { const a = new Uint32Array(1); crypto.getRandomValues(a); return a[0] % n; };
    const money = (v) => `${Number(v).toFixed(2)} ${data.business.currency}`;

    // ── shared helpers ──
    const toastEl = $('[data-toast]');
    let toastTimer;
    const toast = (msg) => {
        toastEl.textContent = msg;
        toastEl.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toastEl.hidden = true; }, 3400);
    };
    const log = (msg) => {
        const list = $('[data-log]');
        if (!list) return;
        const li = document.createElement('li');
        const time = document.createElement('time');
        time.textContent = new Date().toLocaleTimeString(rtl ? 'ar' : 'en', { hour: '2-digit', minute: '2-digit' });
        const span = document.createElement('span');
        span.textContent = msg;
        li.append(time, span);
        list.prepend(li);
    };
    const steps = $$('[data-step]');
    const stepDone = (i) => {
        steps[i]?.classList.add('done');
        steps.forEach((s) => s.classList.remove('now'));
        steps.find((s) => !s.classList.contains('done'))?.classList.add('now');
    };
    steps[0]?.classList.add('now');
    const show = (name) => $$('[data-screen]', phone).forEach((s) => { s.hidden = s.dataset.screen !== name; });
    const toTop = () => phone.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });

    root.querySelector('[data-reset]')?.addEventListener('click', () => location.reload());
    phone.addEventListener('click', (e) => { if (e.target.closest('[data-noop]')) { e.preventDefault(); toast(i18n.noop_toast); } });

    /** Wheel: segments with alternating tones; an odd count gets a third tone on the last slice. */
    const buildWheel = (svg, labels) => {
        const n = labels.length;
        const ns = 'http://www.w3.org/2000/svg';
        svg.replaceChildren();
        labels.forEach((label, i) => {
            const a0 = ((360 / n) * i - 90) * Math.PI / 180;
            const a1 = ((360 / n) * (i + 1) - 90) * Math.PI / 180;
            const tone = n % 2 && i === n - 1 ? 'c' : (i % 2 ? 'b' : 'a');
            const p = document.createElementNS(ns, 'path');
            p.setAttribute('d', `M0 0 L${100 * Math.cos(a0)} ${100 * Math.sin(a0)} A100 100 0 ${360 / n > 180 ? 1 : 0} 1 ${100 * Math.cos(a1)} ${100 * Math.sin(a1)} Z`);
            p.setAttribute('class', `seg-${tone}`);
            const tx = document.createElementNS(ns, 'text');
            tx.setAttribute('transform', `rotate(${(360 / n) * (i + 0.5) - 90}) translate(58 0)`);
            tx.setAttribute('text-anchor', 'middle');
            tx.setAttribute('dominant-baseline', 'middle');
            tx.setAttribute('class', `t-${tone}`);
            tx.textContent = label.length > 15 ? `${label.slice(0, 14)}…` : label;
            svg.append(p, tx);
        });
        const hub = document.createElementNS(ns, 'circle');
        hub.setAttribute('r', '9');
        hub.setAttribute('fill', '#c39956');
        svg.append(hub);
    };
    const spinTo = (svg, index, n) => new Promise((resolve) => {
        svg.style.transition = 'none';
        svg.style.transform = 'rotate(0deg)';
        void svg.getBoundingClientRect();
        svg.style.transition = '';
        const jitter = (random(60) / 100 - 0.3) * (360 / n);
        requestAnimationFrame(() => { svg.style.transform = `rotate(${-360 * 6 - (360 / n) * (index + 0.5) + jitter}deg)`; });
        setTimeout(resolve, reduced ? 0 : 4800);
    });

    /* ═════════════ Loyalty ═════════════ */
    if (payload.bundle === 'loyalty') {
        const total = data.stamps;
        const s = { stamps: data.start, day: 1, today: false, visits: 0, codes: 0, pin: '', timer: null };
        const stampEls = $$('[data-stamps] li', phone);
        const note = $('[data-card-note]', phone);
        const paint = (pressed = -1) => {
            stampEls.forEach((li, i) => { li.classList.toggle('on', i < s.stamps); li.classList.toggle('press', i === pressed && !reduced); });
            $('[data-count]', phone).textContent = t('count', { n: s.stamps, total });
            $('[data-o-day]').textContent = s.day;
            $('[data-o-visits]').textContent = s.visits;
            $('[data-o-codes]').textContent = s.codes;
        };
        paint();

        const dots = $$('[data-pin-dots] i', phone);
        const paintPin = () => dots.forEach((d, i) => d.classList.toggle('on', i < s.pin.length));
        const stopTimer = () => clearInterval(s.timer);

        const tap = $('[data-act="tap"]', phone);
        tap.addEventListener('click', () => {
            if (s.stamps >= total) { show('reward'); return; } // full card: the reward waits
            tap.classList.add('is-tapping');
            stepDone(0);
            setTimeout(() => {
                tap.classList.remove('is-tapping');
                s.pin = '';
                paintPin();
                show('pin');
                toTop();
                let left = 45;
                const out = $('[data-timer]', phone);
                out.textContent = left;
                stopTimer();
                s.timer = setInterval(() => {
                    left -= 1;
                    out.textContent = Math.max(0, left);
                    if (left <= 0) { stopTimer(); show('card'); toast(i18n.expired); }
                }, 1000);
            }, reduced ? 0 : 900);
        });

        const checkIn = () => {
            stopTimer();
            stepDone(1);
            show('card');
            toTop();
            if (s.stamps >= total) { show('reward'); return; }
            if (s.today) {
                note.textContent = i18n.already;
                log(i18n.log_refused);
                return;
            }
            s.stamps += 1;
            s.visits += 1;
            s.today = true;
            note.textContent = i18n.stamped;
            paint(s.stamps - 1);
            log(t('log_visit', { name: data.customer, n: s.stamps }));
            stepDone(2);
            if (s.stamps >= total) {
                log(i18n.log_reward);
                setTimeout(() => { show('reward'); stepDone(3); }, reduced ? 300 : 1300);
            }
        };
        $('.pad', phone).addEventListener('click', (e) => {
            const b = e.target.closest('button');
            if (!b) return;
            if (b.hasAttribute('data-back')) s.pin = s.pin.slice(0, -1);
            else if (s.pin.length < 4) s.pin += b.dataset.digit;
            paintPin();
            if (s.pin.length === 4) setTimeout(checkIn, 250);
        });

        $('[data-act="next-day"]').addEventListener('click', () => {
            s.day += 1;
            s.today = false;
            note.textContent = $('[data-card-note]', phone).dataset.base ?? note.textContent;
            log(i18n.log_day);
            paint();
            if (s.stamps >= 2 + data.start) stepDone(3);
        });
        note.dataset.base = note.textContent;

        // The prize is weighted like the real game; on the real system the server decides it.
        const pickPrize = () => {
            const sum = data.prizes.reduce((a, p) => a + p.weight, 0);
            let r = random(sum);
            return data.prizes.findIndex((p) => (r -= p.weight) < 0);
        };
        const result = (i) => {
            const prize = data.prizes[i];
            show('result');
            stepDone(4);
            const codeEl = $('[data-code]', phone);
            if (prize.none) {
                $('[data-prize]', phone).textContent = i18n.no_prize;
                codeEl.textContent = '';
                $('[data-code-hint]', phone).textContent = i18n.no_code;
                log(i18n.log_none);
                return;
            }
            const code = `D${1000 + random(9000)}`;
            $('[data-prize]', phone).textContent = prize.label;
            codeEl.textContent = code;
            $('[data-code-hint]', phone).textContent = $('[data-code-hint]', phone).dataset.base;
            s.codes += 1;
            paint();
            log(t('log_code', { code, prize: prize.label }));
            const list = $('[data-o-codelist]');
            list.querySelector('.owner__empty')?.remove();
            const li = document.createElement('li');
            li.className = 'is-new';
            li.innerHTML = '<span><span class="code"></span> <span class="muted"></span></span><button type="button"></button>';
            li.querySelector('.code').textContent = code;
            li.querySelector('.muted').textContent = prize.label;
            const btn = li.querySelector('button');
            btn.textContent = i18n.redeem;
            btn.addEventListener('click', () => {
                btn.replaceWith(Object.assign(document.createElement('span'), { className: 'muted', textContent: i18n.redeemed }));
                log(t('log_redeemed', { code }));
            }, { once: true });
            list.prepend(li);
        };
        $('[data-code-hint]', phone).dataset.base = $('[data-code-hint]', phone).textContent;

        $('[data-act="wheel"]', phone).addEventListener('click', async () => {
            show('wheel');
            const svg = $('[data-wheel-disc]', phone);
            buildWheel(svg, data.prizes.map((p) => p.label));
            const i = pickPrize();
            await spinTo(svg, i, data.prizes.length);
            result(i);
        });

        $('[data-act="scratch"]', phone).addEventListener('click', () => {
            show('scratch');
            const i = pickPrize();
            $('[data-scratch-prize]', phone).textContent = data.prizes[i].none ? i18n.no_prize : data.prizes[i].label;
            const c = $('[data-scratch-cover]', phone);
            if (reduced) { result(i); return; }
            const ctx = c.getContext('2d');
            c.width = c.offsetWidth;
            c.height = c.offsetHeight;
            ctx.globalCompositeOperation = 'source-over';
            ctx.fillStyle = getComputedStyle(phone).getPropertyValue('--ac').trim() || '#8a6a32';
            ctx.fillRect(0, 0, c.width, c.height);
            ctx.globalCompositeOperation = 'destination-out';
            c.style.opacity = 1;
            let down = false;
            let done = false;
            const at = (e) => { const r = c.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
            const rub = ([x, y]) => { ctx.beginPath(); ctx.arc(x, y, 20, 0, Math.PI * 2); ctx.fill(); };
            const check = () => {
                if (done) return;
                const px = ctx.getImageData(0, 0, c.width, c.height).data;
                let clear = 0;
                for (let k = 3; k < px.length; k += 64) if (px[k] === 0) clear++;
                if (clear / (px.length / 64) > 0.45) { done = true; c.style.transition = 'opacity .5s'; c.style.opacity = 0; setTimeout(() => result(i), 700); }
            };
            c.onpointerdown = (e) => { down = true; c.setPointerCapture(e.pointerId); rub(at(e)); };
            c.onpointermove = (e) => { if (down) rub(at(e)); };
            c.onpointerup = () => { down = false; check(); };
        });

        $('[data-act="restart"]', phone).addEventListener('click', () => {
            s.stamps = 0; // the counter restarts after the reward
            note.textContent = note.dataset.base;
            paint();
            show('card');
            toTop();
        });
    }

    /* ═════════════ Offers & marketing ═════════════ */
    if (payload.bundle === 'marketing') {
        const themes = Object.fromEntries(data.themes.map((th) => [th.key, th]));
        const s = { theme: 'ivory-editorial', event: false, campaign: false, idx: 0, paused: 0, left: data.event.seconds };
        const eventEl = $('[data-event]', phone);
        const track = $('[data-track]', phone);
        const dotsEl = $('[data-dots]', phone);

        const applyLook = () => {
            const key = s.campaign ? data.campaign.theme : (s.event ? data.event.theme : s.theme);
            const th = themes[key];
            phone.style.setProperty('--bg', th.colors.background);
            phone.style.setProperty('--fg', th.colors.text);
            phone.style.setProperty('--ac', th.colors.accent);
            phone.classList.toggle('is-serif', th.font === 'serif');
            phone.classList.remove('links-line', 'links-block', 'links-outline');
            phone.classList.add(`links-${th.links}`);
            $('[data-state]').textContent = s.campaign ? i18n.state_campaign : (s.event ? i18n.state_event : t('state_base', { theme: themes[s.theme].name }));
            $$('[data-theme-key]').forEach((b) => b.setAttribute('aria-checked', String(b.dataset.themeKey === s.theme)));
        };

        const renderOffers = () => {
            const list = s.campaign ? [{ ...data.campaign.offer, campaign: true }, ...data.offers] : data.offers;
            track.replaceChildren();
            dotsEl.replaceChildren();
            list.forEach((o, i) => {
                const el = document.createElement('article');
                el.className = 'ps-offer';
                el.innerHTML = '<span class="tagc" hidden></span><h4></h4><p class="price"><s hidden></s><strong></strong></p><p class="until" hidden></p>';
                el.querySelector('h4').textContent = o.name;
                if (o.campaign) { const tg = el.querySelector('.tagc'); tg.hidden = false; tg.textContent = data.campaign.name; }
                if (o.old) { const st = el.querySelector('s'); st.hidden = false; st.textContent = money(o.old); }
                el.querySelector('strong').textContent = money(o.new);
                if (o.until) { const u = el.querySelector('.until'); u.hidden = false; u.textContent = o.until; }
                track.append(el);
                const d = document.createElement('button');
                d.type = 'button';
                d.setAttribute('aria-label', `${i + 1} / ${list.length}`);
                d.addEventListener('click', () => { s.paused = Date.now(); go(i); });
                dotsEl.append(d);
            });
            s.idx = 0;
            track.scrollLeft = 0;
            paintDots();
        };
        const paintDots = () => $$('button', dotsEl).forEach((d, i) => d.toggleAttribute('aria-current', i === s.idx));
        const go = (i) => {
            const n = track.children.length;
            s.idx = (i + n) % n;
            track.scrollTo({ left: (rtl ? -1 : 1) * s.idx * track.clientWidth, behavior: reduced ? 'auto' : 'smooth' });
            paintDots();
        };
        track.addEventListener('scroll', () => { s.idx = Math.round(Math.abs(track.scrollLeft) / track.clientWidth); paintDots(); }, { passive: true });
        ['pointerdown', 'touchstart', 'wheel'].forEach((ev) => track.addEventListener(ev, () => { s.paused = Date.now(); }, { passive: true }));
        if (!reduced) setInterval(() => { if (Date.now() - s.paused > 8000) go(s.idx + 1); }, 4500);

        const fmt = (sec) => [Math.floor(sec / 3600), Math.floor(sec / 60) % 60, sec % 60].map((v) => String(v).padStart(2, '0')).join(':');
        const cd = $('[data-countdown]', phone);
        cd.textContent = fmt(s.left);
        setInterval(() => { if (s.event && s.left > 0) { s.left -= 1; cd.textContent = fmt(s.left); } }, 1000);

        $('[data-swatches]').addEventListener('click', (e) => {
            const b = e.target.closest('[data-theme-key]');
            if (!b) return;
            s.theme = b.dataset.themeKey;
            applyLook();
            log(t('log_theme', { name: themes[s.theme].name }));
            stepDone(0);
        });
        $('[data-toggle="event"]').addEventListener('change', (e) => {
            s.event = e.target.checked;
            eventEl.hidden = !s.event;
            applyLook();
            log(s.event ? i18n.log_event_on : i18n.log_event_off);
            if (s.event) { stepDone(1); toTop(); } else if (!s.campaign) stepDone(4);
        });
        $('[data-toggle="campaign"]').addEventListener('change', (e) => {
            s.campaign = e.target.checked;
            applyLook();
            renderOffers();
            log(s.campaign ? i18n.log_campaign_on : i18n.log_campaign_off);
            if (s.campaign) { stepDone(2); track.scrollIntoView({ block: 'nearest' }); } else if (!s.event) stepDone(4);
        });
        track.addEventListener('scroll', () => stepDone(3), { once: true, passive: true });

        applyLook();
        renderOffers();
    }

    /* ═════════════ Reviews & engagement ═════════════ */
    if (payload.bundle === 'engagement') {
        const s = {
            ratings: [...data.seed_ratings],
            choices: [...data.seed_choices],
            comments: [...data.seed_comments],
            answered: false,
            entries: data.entries.map(([name, phone]) => ({ name, phone, out: false })),
            mine: new Set(),
            winner: null,
            closed: false,
            confirmed: false,
        };

        const renderSurvey = () => {
            const n = s.ratings.length;
            const avg = n ? (s.ratings.reduce((a, b) => a + b, 0) / n).toFixed(1) : '—';
            $('[data-o-total]').textContent = n;
            $('[data-o-avg]').textContent = `${avg}`;
            const bars = $('[data-bars]');
            bars.replaceChildren();
            for (let r = 5; r >= 1; r -= 1) {
                const c = s.ratings.filter((v) => v === r).length;
                const pct = n ? Math.round((c * 100) / n) : 0;
                const li = document.createElement('li');
                li.innerHTML = `<span>${r}</span><span><i></i></span><span>${c} · ${pct}%</span>`;
                bars.append(li);
                requestAnimationFrame(() => { li.querySelector('i').style.width = `${pct}%`; });
            }
            const list = $('[data-comments]');
            list.replaceChildren(...s.comments.slice(-4).reverse().map((c) => Object.assign(document.createElement('li'), { textContent: c })));
        };
        const renderEntries = () => {
            $('[data-o-entries]').textContent = t('entries', { n: s.entries.length });
            const list = $('[data-entries]');
            list.replaceChildren(...s.entries.slice().reverse().map((e) => {
                const li = document.createElement('li');
                const a = document.createElement('span');
                a.textContent = `${e.name}${s.mine.has(e) ? ` ${i18n.you}` : ''}`;
                if (e === s.winner) a.style.fontWeight = '700';
                const b = document.createElement('span');
                b.className = 'muted';
                b.dir = 'ltr';
                b.textContent = e.phone;
                if (e.out) a.style.textDecoration = 'line-through';
                li.append(a, b);
                return li;
            }));
        };
        renderSurvey();
        renderEntries();

        const done = (msg) => { $('[data-done]', phone).textContent = msg; show('done'); toTop(); };
        phone.addEventListener('click', (e) => {
            const act = e.target.closest('[data-act]')?.dataset.act;
            if (!act) return;
            e.preventDefault();
            if (act === 'review') { toast(i18n.review_toast); stepDone(1); }
            if (act === 'survey') { show('survey'); toTop(); }
            if (act === 'draw') { if (s.closed) done(i18n.draw_closed); else { show('draw'); toTop(); } }
            if (act === 'home') { show('page'); toTop(); }
        });

        $('[data-survey]', phone).addEventListener('submit', (e) => {
            e.preventDefault();
            const f = e.target;
            const rating = Number(new FormData(f).get('q0'));
            const err = $('[data-err]', f);
            err.hidden = !!rating;
            if (!rating) return;
            if (s.answered) { done(i18n.survey_already); return; }
            s.answered = true;
            s.ratings.push(rating);
            const choice = new FormData(f).get('q1');
            if (choice !== null) s.choices[Number(choice)] += 1;
            const text = String(new FormData(f).get('q2') || '').trim();
            if (text) s.comments.push(text.slice(0, 300));
            renderSurvey();
            log(t('log_survey', { rating }));
            done(i18n.survey_done);
            stepDone(0);
            f.reset();
        });

        $('[data-draw-form]', phone).addEventListener('submit', (e) => {
            e.preventDefault();
            const f = e.target;
            const err = $('[data-err]', f);
            const name = f.name.value.trim();
            const digits = f.phone.value.replace(/[\s\-().]/g, '').replace(/^00/, '+');
            const fail = !name || name.length < 2 ? i18n.draw_name : (!/^\+?[0-9]{7,15}$/.test(digits) ? i18n.draw_phone : (!f.consent.checked ? i18n.draw_consent : ''));
            err.textContent = fail;
            err.hidden = !fail;
            if (fail) return;
            if (s.closed) { done(i18n.draw_closed); return; }
            if ([...s.mine].some((m) => m.raw === digits)) { done(i18n.draw_dup); return; }
            const entry = { name: name.slice(0, 40), phone: f.phone.value.trim().slice(0, 20), raw: digits, out: false };
            s.entries.push(entry);
            s.mine.add(entry);
            renderEntries();
            log(t('log_entry', { name: entry.name }));
            done(i18n.draw_done);
            stepDone(2);
            f.reset();
        });

        $$('[data-otab]').forEach((b) => b.addEventListener('click', () => {
            $$('[data-otab]').forEach((x) => x.setAttribute('aria-selected', String(x === b)));
            $$('[data-opanel]').forEach((p) => { p.hidden = p.dataset.opanel !== b.dataset.otab; });
        }));

        const wheelBox = $('[data-owheel]');
        const svg = $('[data-owheel-disc]');
        const winnerBox = $('[data-winner]');
        const [spinBtn, confirmBtn, againBtn] = ['spin', 'confirm', 'again'].map((a) => $(`[data-act="${a}"]`));
        const pick = async (again) => {
            const eligible = s.entries.filter((e) => !e.out);
            if (!eligible.length) { toast(i18n.none_left); return; }
            s.closed = true;
            const winner = eligible[random(eligible.length)];
            // The wheel shows up to 12 names including the winner.
            const others = eligible.filter((e) => e !== winner).sort(() => random(3) - 1).slice(0, 11);
            const at = random(others.length + 1);
            const shown = [...others];
            shown.splice(at, 0, winner);
            wheelBox.hidden = false;
            winnerBox.hidden = true;
            [spinBtn, confirmBtn, againBtn].forEach((b) => { b.disabled = true; });
            buildWheel(svg, shown.map((e) => e.name));
            wheelBox.scrollIntoView({ block: 'nearest', behavior: reduced ? 'auto' : 'smooth' });
            await spinTo(svg, at, shown.length);
            s.winner = winner;
            winnerBox.hidden = false;
            winnerBox.innerHTML = '<p></p><strong></strong><p dir="ltr"></p>';
            winnerBox.children[0].textContent = i18n.winner_picked;
            winnerBox.children[1].textContent = winner.name;
            winnerBox.children[2].textContent = winner.phone;
            log(again ? t('log_again', { name: again }) : t('log_pick', { n: eligible.length }));
            spinBtn.hidden = true;
            confirmBtn.hidden = false;
            againBtn.hidden = eligible.length < 2;
            [confirmBtn, againBtn].forEach((b) => { b.disabled = false; });
            renderEntries();
            stepDone(3);
        };
        spinBtn.addEventListener('click', () => pick(null));
        againBtn.addEventListener('click', () => {
            const prev = s.winner;
            prev.out = true;
            pick(prev.name);
        });
        confirmBtn.addEventListener('click', () => {
            s.confirmed = true;
            winnerBox.children[0].textContent = i18n.winner_confirmed;
            confirmBtn.hidden = true;
            againBtn.hidden = true;
            log(t('log_confirm', { name: s.winner.name }));
            stepDone(4);
        });
    }
}
