/*
 * Website editor (Super Admin and owner). Progressive enhancement: every form also works without JavaScript.
 * - Saves go through fetch() to the draft, so typed text in other steps is never lost and the page never reloads
 *   (except after a new design, a new offer or Publish, where the whole editor must show the new state).
 * - The live preview iframe reloads after each save and can jump to a block (#astrea-w-<key>).
 * - Unsaved edits are tracked; leaving the page with unsaved edits asks first.
 */
const root = document.querySelector('[data-editor]');

if (root) {
    const status = root.querySelector('[data-save-status]');
    const frame = root.querySelector('[data-preview-frame]');
    const loading = root.querySelector('[data-preview-loading]');
    const pane = root.querySelector('[data-preview-pane]');
    const previewUrl = root.dataset.preview;
    const dirty = new Set();
    const label = (key, time) => (root.dataset[key] || '').replace(':time', time || '');

    const setStatus = (text, state) => {
        if (!status) return;
        status.textContent = text;
        status.dataset.state = state || '';
    };

    // ---- Preview -------------------------------------------------------------------------------
    const reloadPreview = (focus) => {
        if (!frame) return;
        if (loading) loading.hidden = false;
        frame.src = previewUrl + '?t=' + Date.now() + (focus ? '#' + focus : '');
    };
    frame?.addEventListener('load', () => { if (loading) loading.hidden = true; });

    root.querySelectorAll('[data-device]').forEach((btn) => btn.addEventListener('click', () => {
        root.querySelectorAll('[data-device]').forEach((b) => {
            b.classList.toggle('is-on', b === btn);
            b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
        });
        root.querySelector('[data-frame]').dataset.frame = btn.dataset.device;
    }));

    const openPane = () => { pane?.classList.add('is-open'); document.documentElement.classList.add('editor-preview-open'); };
    const closePane = () => { pane?.classList.remove('is-open'); document.documentElement.classList.remove('editor-preview-open'); };
    root.querySelector('[data-preview-close]')?.addEventListener('click', closePane);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePane(); });

    // On phones the Preview button opens the preview full-screen inside the editor (unsaved text stays).
    root.querySelector('[data-preview-open]')?.addEventListener('click', (e) => {
        if (window.matchMedia('(max-width: 1023px)').matches) {
            e.preventDefault();
            openPane();
        }
    });

    root.addEventListener('click', (e) => {
        const jump = e.target.closest('[data-preview-jump]');
        if (jump) {
            reloadPreview(jump.dataset.previewJump);
            if (window.matchMedia('(max-width: 1023px)').matches) openPane();
        }
    });

    // ---- Step tabs -----------------------------------------------------------------------------
    const tabs = [...root.querySelectorAll('[data-step-tab]')];
    const steps = [...root.querySelectorAll('[data-step]')];
    const markStep = (n) => tabs.forEach((t) => (t.dataset.stepTab === String(n) ? t.setAttribute('aria-current', 'step') : t.removeAttribute('aria-current')));
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.filter((en) => en.isIntersecting).forEach((en) => markStep(en.target.dataset.step));
        }, { rootMargin: '-30% 0px -60% 0px' });
        steps.forEach((s) => io.observe(s));
    }
    root.addEventListener('click', (e) => {
        const link = e.target.closest('[data-step-link]');
        if (link) markStep(link.dataset.stepLink);
    });

    // ---- Design choice -------------------------------------------------------------------------
    root.querySelectorAll('[data-design-choice]').forEach((radio) => radio.addEventListener('change', () => {
        root.querySelectorAll('[data-design-pane]').forEach((p) => { p.hidden = p.dataset.designPane !== radio.value; });
    }));

    // ---- Slug preview, copy --------------------------------------------------------------------
    const slug = document.querySelector('[data-slug-input]');
    const slugOut = document.querySelector('[data-slug-preview]');
    slug?.addEventListener('input', () => {
        slug.value = slug.value.toLowerCase().replace(/[^a-z0-9-]/g, '-').replace(/-{2,}/g, '-');
        if (slugOut) slugOut.textContent = slugOut.dataset.base + slug.value;
    });

    root.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-copy]');
        if (!btn) return;
        try {
            await navigator.clipboard.writeText(btn.dataset.copy);
            const before = btn.textContent;
            btn.textContent = btn.dataset.copied;
            setTimeout(() => { btn.textContent = before; }, 1600);
        } catch { window.prompt('', btn.dataset.copy); }
    });

    // ---- Links manager -------------------------------------------------------------------------
    const list = root.querySelector('[data-link-rows]');
    const template = root.querySelector('[data-link-template]');
    let nextIndex = 1000;
    const renumber = () => {
        // Keep the posted order equal to the visual order.
        list?.querySelectorAll('[data-link-row]').forEach((row, i) => {
            row.querySelectorAll('[name^="links["]').forEach((el) => { el.name = el.name.replace(/^links\[[^\]]+\]/, `links[${i}]`); });
        });
    };
    root.querySelector('[data-link-add]')?.addEventListener('click', () => {
        if (!list || !template) return;
        const html = template.innerHTML.replaceAll('__I__', String(nextIndex++));
        list.insertAdjacentHTML('beforeend', html);
        renumber();
        list.lastElementChild?.querySelector('input[type=url]')?.focus();
        markDirty(list.closest('form'));
    });
    list?.addEventListener('click', (e) => {
        const row = e.target.closest('[data-link-row]');
        if (!row) return;
        if (e.target.closest('[data-link-remove]')) {
            row.remove();
        } else if (e.target.closest('[data-link-move]')) {
            const dir = Number(e.target.closest('[data-link-move]').dataset.linkMove);
            const sibling = dir < 0 ? row.previousElementSibling : row.nextElementSibling;
            if (!sibling) return;
            dir < 0 ? sibling.before(row) : sibling.after(row);
            e.target.closest('button').focus();
        } else {
            return;
        }
        renumber();
        markDirty(list.closest('form'));
    });

    // ---- Dirty tracking ------------------------------------------------------------------------
    const forms = [...root.querySelectorAll('form[data-editor-form]')].filter((f) => f.dataset.editorForm !== 'publish');
    const textForms = ['info', 'look', 'links', 'hours'];
    function markDirty(form) {
        if (!form || !textForms.includes(form.dataset.editorForm)) return;
        dirty.add(form);
        setStatus(label('dirtyLabel'), 'dirty');
    }
    forms.forEach((form) => {
        form.addEventListener('input', () => markDirty(form));
        if ('autosubmit' in form.dataset) {
            form.addEventListener('change', () => form.requestSubmit());
        }
    });
    window.addEventListener('beforeunload', (e) => {
        if (dirty.size) { e.preventDefault(); e.returnValue = ''; }
    });

    // ---- Saving --------------------------------------------------------------------------------
    const clearErrors = (form) => {
        form.querySelectorAll('.js-error').forEach((el) => el.remove());
        form.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.setAttribute('aria-invalid', 'false'));
    };
    const showErrors = (form, errors) => {
        let first = null;
        Object.entries(errors).forEach(([key, messages]) => {
            const name = key.split('.').map((part, i) => (i === 0 ? part : `[${part}]`)).join('');
            const field = form.querySelector(`[name="${CSS.escape(name)}"]:not([type=hidden])`) || form.querySelector(`[name^="${CSS.escape(key.split('.')[0])}"]`);
            const p = document.createElement('p');
            p.className = 'error js-error';
            p.textContent = messages[0];
            if (field) {
                field.setAttribute('aria-invalid', 'true');
                (field.closest('.field') || field.closest('label') || field.parentElement).append(p);
                first = first || field;
            } else {
                form.prepend(p);
            }
        });
        first?.focus();
    };

    async function save(form) {
        clearErrors(form);
        setStatus(label('savingLabel'), 'saving');
        const body = new FormData(form);
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await res.json().catch(() => ({}));
            if (res.status === 422) {
                showErrors(form, data.errors || {});
                setStatus(label('errorLabel'), 'error');
                if (form.dataset.editorForm === 'widget') form.reset();
                return false;
            }
            if (!res.ok) {
                setStatus(data.message || label('errorLabel'), 'error');
                return false;
            }
            dirty.delete(form);
            if (data.reload) {
                dirty.clear();
                window.location.hash = data.focus_id ? data.focus_id : form.closest('[data-step]') ? 'step-' + form.closest('[data-step]').dataset.step : '';
                window.location.reload();
                return true;
            }
            setStatus(dirty.size ? label('dirtyLabel') : label('savedLabel', data.saved_at), dirty.size ? 'dirty' : 'saved');
            if (data.logo) {
                const box = root.querySelector('[data-logo-box]');
                if (box) box.innerHTML = `<img src="${data.logo}" alt="">`;
            }
            if (data.url && slugOut) slugOut.textContent = data.url;
            reloadPreview(data.focus);
            return true;
        } catch {
            setStatus(label('errorLabel'), 'error');
            return false;
        }
    }

    forms.forEach((form) => form.addEventListener('submit', (e) => {
        if (form.dataset.confirm && form.dataset.confirmed !== '1') return; // app.js asks first
        e.preventDefault();
        e.stopImmediatePropagation();
        save(form);
    }, true));

    root.querySelector('[data-save-all]')?.addEventListener('click', async () => {
        if (!dirty.size) {
            setStatus(label('savedLabel', new Date().toTimeString().slice(0, 5)), 'saved');
            return;
        }
        for (const form of [...dirty]) {
            if (!(await save(form))) break;
        }
    });

    // Publishing saves pending text first, so nothing typed is left out; then app.js asks to confirm.
    const publish = root.querySelector('form[data-editor-form="publish"]');
    publish?.addEventListener('submit', async (e) => {
        if (!dirty.size) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        for (const form of [...dirty]) {
            if (!(await save(form))) return;
        }
        publish.requestSubmit();
    }, true);
}
