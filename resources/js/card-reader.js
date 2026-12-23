/*
 * ASTREA card reader. Added at the end of an uploaded loyalty card, inside its sandbox. It gets the visit count from
 * the page and fills the card:
 *   data-astrea-day="1" … "7"   gets the class "is-on" when that visit is collected ("is-new" on the latest one)
 *   data-astrea="count | left | name | business | message"   gets the text;  data-astrea="logo" on an <img> gets the logo
 * Without marks it looks for boxes that say Day 1 … Day 7 (or يوم 1), then for a row of exactly seven stamps.
 */
(function () {
    var max = 7, boxes = {}, how = 'marks', first = true;
    var all = function (q, r) { return [].slice.call((r || document).querySelectorAll(q)); };
    var latin = function (s) { return s.replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }); };

    function marks() {
        all('[data-astrea-day]').forEach(function (e) { var n = +e.getAttribute('data-astrea-day'); if (n >= 1 && n <= max) (boxes[n] = boxes[n] || []).push(e); });
        return Object.keys(boxes).length;
    }
    function words() {
        var found = {};
        all('body *').forEach(function (e) {
            if (/^(SCRIPT|STYLE|TITLE)$/.test(e.tagName)) return;
            var m = latin(e.textContent.trim().replace(/\s+/g, ' ')).match(/^\D{0,3}(?:day|يوم|اليوم)\s*0?([1-7])(?!\d)/i);
            if (m && (latin(e.textContent).match(/(?:day|يوم)\s*\d/gi) || []).length === 1 && !found[m[1]]) found[m[1]] = e; // the outermost box with only this day
        });
        if (Object.keys(found).length < max) return 0;
        for (var n in found) boxes[n] = [found[n]];
        return max;
    }
    function rows() {
        var best = null;
        all('body *').forEach(function (p) {
            var by = {};
            [].slice.call(p.children).forEach(function (c) { var k = c.tagName + '.' + (String(c.getAttribute('class') || '').split(/\s+/)[0]); (by[k] = by[k] || []).push(c); });
            for (var k in by) if (by[k].length === max && /stamp|day|visit|box|slot|tick|check|circle|dot|cell|punch|star|li\./i.test(k)) best = best || by[k];
        });
        if (!best) return 0;
        best.forEach(function (e, i) { boxes[i + 1] = [e]; });
        return max;
    }

    if (!marks()) how = words() ? 'words' : (rows() ? 'row' : 'none');
    var own = window.ASTREA_OWN_LOOK === true; // set by the server: the design has its own .is-on look
    if (how !== 'none' && !own) {
        // The design has no "collected" look of its own: waiting days are faded, collected ones are full.
        var css = document.createElement('style');
        css.textContent = '.astrea-off{opacity:.32!important;filter:grayscale(1)}.astrea-day{transition:opacity .4s,filter .4s}';
        document.head.appendChild(css);
    }

    var sent = 0;
    function size() {
        if (sent > 11) return; // a design made of screen heights must not make the frame grow for ever
        sent += 1;
        var top = Infinity, bottom = 0, s = getComputedStyle(document.body);
        [].slice.call(document.body.children).forEach(function (c) { var r = c.getBoundingClientRect(); if (r.height) { top = Math.min(top, r.top); bottom = Math.max(bottom, r.bottom); } });
        var h = bottom > top ? bottom - top + parseFloat(s.paddingTop) + parseFloat(s.paddingBottom) : document.body.scrollHeight;
        parent.postMessage({ type: 'astrea-card-size', height: Math.ceil(h), days: Object.keys(boxes).length, how: how }, '*');
    }

    addEventListener('message', function (e) {
        var d = e.data;
        if (e.source !== parent || !d || d.type !== 'astrea-card') return;
        for (var n in boxes) boxes[n].forEach(function (b) {
            var on = +n <= d.count;
            b.classList.toggle('is-on', on);
            b.classList.toggle('is-new', !!d.fresh && +n === d.count);
            if (!own) { b.classList.add('astrea-day'); b.classList.toggle('astrea-off', !on); }
        });
        all('[data-astrea]').forEach(function (el) {
            var k = el.getAttribute('data-astrea');
            if (k === 'logo') { if (d.logo && el.tagName === 'IMG') { el.src = d.logo; el.hidden = false; } }
            else if (['count', 'left', 'name', 'business', 'message'].indexOf(k) > -1 && d[k] !== null) el.textContent = d[k];
        });
        document.documentElement.setAttribute('data-count', d.count);
        // For the design's own animations: document.addEventListener('astrea:card', e => e.detail.count)
        document.dispatchEvent(new CustomEvent('astrea:card', { detail: d }));
        if (first) { first = false; if (window.ResizeObserver) new ResizeObserver(size).observe(document.body); }
        size();
    });
    size();
    addEventListener('load', size);
})();
