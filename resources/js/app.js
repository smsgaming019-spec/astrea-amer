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
