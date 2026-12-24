/*
 * The small "Back" button. It leads to the page this person was on before, in this tab only (sessionStorage),
 * not simply one step back in the browser: after saving a form the browser's "back" shows the same page again.
 * - The same page twice in a row counts once (saving, filters, language).
 * - Going back to the page before removes the last one, so Back never goes round in circles.
 * - "New …" forms are skipped once something else is open. Error pages and the password check are never remembered.
 * - Sign-in screens clear the list. Without JavaScript or an earlier page, the button keeps its own address.
 */
const KEY = 'astrea.trail';

export function initBack() {
    const read = () => { try { return JSON.parse(sessionStorage.getItem(KEY)) || []; } catch { return []; } };
    const write = (trail) => { try { sessionStorage.setItem(KEY, JSON.stringify(trail.slice(-30))); } catch { /* private mode: the button keeps its own address */ } };
    const path = (href) => new URL(href, window.location.origin).pathname;

    const run = () => {
        if (document.body.hasAttribute('data-back-reset')) {
            write([]);
            return;
        }
        const trail = read();
        const here = window.location.pathname;
        const failed = document.body.hasAttribute('data-back-skip') || (performance.getEntriesByType('navigation')[0]?.responseStatus || 200) >= 400;
        if (!failed) {
            const last = trail.length - 1;
            if (last >= 1 && path(trail[last]) !== here && path(trail[last - 1]) === here) trail.pop();
            else if (last >= 0 && (path(trail[last]) === here || /\/(create|new)$/.test(path(trail[last])))) trail.pop();
            if (!trail.length || path(trail[trail.length - 1]) !== here) trail.push(window.location.pathname + window.location.search);
            else trail[trail.length - 1] = window.location.pathname + window.location.search;
            write(trail);
        }
        const before = failed ? trail[trail.length - 1] : trail[trail.length - 2];
        if (!before) return;
        const target = new URL(before, window.location.origin);
        // The public website keeps its language in the address: go back in the language shown now.
        const lang = new URLSearchParams(window.location.search).get('lang');
        if (lang) target.searchParams.set('lang', lang);
        else target.searchParams.delete('lang');
        document.querySelectorAll('[data-back]').forEach((a) => { a.href = target.href; });
    };
    run();
    window.addEventListener('pageshow', (e) => { if (e.persisted) run(); });
}
