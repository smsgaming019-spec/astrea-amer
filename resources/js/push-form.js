/** Owner → Notifications: live preview, and the picture drawn from the words in the chosen font and colours. */
const root = document.querySelector('[data-push-form]');
if (root) {
    const form = root.querySelector('form');
    const f = (n) => form.elements[n];
    const canvas = root.querySelector('canvas');
    const fonts = JSON.parse(root.dataset.fonts);
    const photo = root.querySelector('[data-photo]');
    const [note, page] = [root.querySelector('[data-note]'), root.querySelector('.offer')];
    let photoUrl = null;

    const wrap = (ctx, text, width) => {
        const lines = [];
        let line = '';
        text.split(/\s+/).forEach((w) => { const t = line ? `${line} ${w}` : w; if (ctx.measureText(t).width > width && line) { lines.push(line); line = w; } else line = t; });
        return [...lines, line];
    };
    const draw = async (title) => {
        const family = fonts[f('font').value];
        await document.fonts.load(`700 60px ${family}`, title).catch(() => {});
        const ctx = canvas.getContext('2d');
        const [w, h] = [canvas.width, canvas.height];
        ctx.fillStyle = f('background').value; ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = f('text').value; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.direction = /[\u0600-\u06ff]/.test(title) ? 'rtl' : 'ltr';
        let size = 132; let lines;
        do { ctx.font = `700 ${size}px ${family}, sans-serif`; lines = wrap(ctx, title, w - 120); size -= 6; } while (size > 40 && (lines.length * size * 1.3 > h - 80 || lines.some((l) => ctx.measureText(l).width > w - 100)));
        lines.forEach((l, i) => ctx.fillText(l, w / 2, h / 2 + (i - (lines.length - 1) / 2) * size * 1.35));
    };
    const paint = async () => {
        const title = f('title').value.trim() || root.dataset.sampleTitle;
        const body = f('body').value.trim() || root.dataset.sampleBody;
        const picture = f('picture').value;
        root.querySelectorAll('[data-t=title]').forEach((e) => { e.textContent = title; });
        root.querySelectorAll('[data-t=body]').forEach((e) => { e.textContent = body; });
        page.style.setProperty('--of-bg', f('background').value);
        page.style.setProperty('--of-text', f('text').value);
        page.style.setProperty('--of-font', fonts[f('font').value]);
        photo.hidden = picture !== 'photo';
        canvas.hidden = picture !== 'design';
        root.querySelectorAll('img[data-photo-view]').forEach((i) => { i.hidden = picture !== 'photo' || !photoUrl; if (photoUrl) i.src = photoUrl; });
        root.querySelector('[data-later]').hidden = f('when').value !== 'later';
        const chosen = form.querySelector('[name=audience]:checked');
        root.querySelector('[data-reach]').textContent = root.dataset.reach.replace(':n', chosen.dataset.count);
        form.querySelectorAll('[data-count-for]').forEach((c) => { const i = f(c.dataset.countFor); c.textContent = `${[...i.value].length} / ${i.maxLength}`; });
        form.querySelector('[data-send]').textContent = root.dataset[f('when').value === 'later' ? 'labelLater' : 'labelNow'];
        if (picture === 'design') await draw(title);
    };
    form.addEventListener('input', paint);
    form.addEventListener('change', (e) => {
        if (e.target === f('image')) { photoUrl = e.target.files[0] ? URL.createObjectURL(e.target.files[0]) : null; }
        paint();
    });
    root.querySelectorAll('[data-colors]').forEach((b) => b.addEventListener('click', () => { [f('background').value, f('text').value] = JSON.parse(b.dataset.colors); paint(); }));
    form.addEventListener('submit', (e) => {
        if (f('picture').value !== 'design' || form.dataset.ready) return;
        e.preventDefault();
        draw(f('title').value.trim()).then(() => canvas.toBlob((blob) => {
            const files = new DataTransfer();
            files.items.add(new File([blob], 'offer.png', { type: 'image/png' }));
            f('image').files = files.files;
            form.dataset.ready = '1';
            form.requestSubmit();
        }, 'image/png'));
    });
    paint();
    note.hidden = false;
}
