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
