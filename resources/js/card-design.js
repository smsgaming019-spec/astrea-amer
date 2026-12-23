/** Super Admin → loyalty card design: live preview while typing. Nothing is saved until "Save". */
import { connectCard } from './card-frame';

const root = document.querySelector('[data-card-design]');
if (root) {
    const texts = JSON.parse(root.dataset.texts);
    const form = root.querySelector('[data-card-form]');
    const card = root.querySelector('.lc');
    const frame = root.querySelector('.lc-frame');
    const view = { ready: root.querySelector('[data-view=ready]'), custom: root.querySelector('[data-view=custom]') };
    let n = 4;
    const field = (name) => form.elements[name];

    const read = root.querySelector('[data-read]');
    const live = frame ? connectCard(frame, ({ days, how }) => {
        read.textContent = (texts.read[how] || '').replace(':n', days);
        read.classList.toggle('error', how === 'none');
    }) : null;

    const paint = () => {
        card.querySelectorAll('[data-astrea-day]').forEach((d) => d.classList.toggle('is-on', +d.dataset.astreaDay <= n));
        card.querySelector('[data-astrea=count]').textContent = n;
        const message = n >= 7 ? texts.ready : texts.gift;
        card.querySelector('[data-astrea=message]').textContent = message;
        live?.update({ count: n, left: 7 - n, message });
    };
    const look = () => {
        ['background', 'text', 'accent', 'stamp', 'mark'].forEach((k) => card.style.setProperty(`--lc-${k}`, field(`colors[${k}]`).value));
        card.classList.toggle('lc--round', field('shape').value === 'round');
        card.classList.toggle('lc--frame', form.querySelector('[type=checkbox][name=frame]').checked);
        card.querySelectorAll('[data-lc=icon]').forEach((s) => { s.innerHTML = form.querySelector('[name=icon]:checked + span').innerHTML; });
        const title = field('title').value.trim() || field('title').placeholder;
        const t = card.querySelector('.lc-title');
        t.textContent = title; t.classList.toggle('lc-title--long', [...title].length > 16);
        const sub = card.querySelector('.lc-sub');
        sub.textContent = field('subtitle').value; sub.hidden = !sub.textContent.trim();
        const img = card.querySelector('.lc-logo');
        const src = { site: root.dataset.siteLogo, own: root.dataset.ownLogo, none: '' }[field('logo_mode').value];
        if (src) img.src = src;
        img.hidden = !src;
        const mode = field('mode').value;
        view.ready.hidden = mode === 'custom'; if (view.custom) view.custom.hidden = mode !== 'custom';
    };

    form.addEventListener('input', look);
    form.addEventListener('change', (e) => {
        if (e.target.name === 'logo' && e.target.files[0]) {
            root.dataset.ownLogo = URL.createObjectURL(e.target.files[0]);
            form.querySelector('[name=logo_mode][value=own]').checked = true;
        }
        look();
    });
    root.querySelectorAll('[data-preset]').forEach((b) => b.addEventListener('click', () => {
        Object.entries(JSON.parse(b.dataset.preset)).forEach(([k, v]) => { field(`colors[${k}]`).value = v; });
        look();
    }));
    root.querySelector('[data-step=add]').addEventListener('click', () => { n = n >= 7 ? 1 : n + 1; paint(); });
    root.querySelector('[data-step=reset]').addEventListener('click', () => { n = 0; paint(); });
    look(); paint();

    const drop = root.querySelector('[data-drop]');
    const input = drop.querySelector('input');
    ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, () => drop.classList.add('is-over')));
    ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, () => drop.classList.remove('is-over')));
    input.addEventListener('change', () => { if (input.files[0]) drop.querySelector('[data-drop-name]').textContent = input.files[0].name; });
}
