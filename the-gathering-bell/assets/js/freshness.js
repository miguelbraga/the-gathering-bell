(() => {
    'use strict';
    const { __, _n, sprintf } = window.wp.i18n;
    const snapshots = new WeakMap();
    const clock = () => performance.now();
    function valid(m) {
        return !!m && typeof m.at === 'string' && Number.isFinite(Date.parse(m.at)) && typeof m.label === 'string' && Number.isInteger(m.age) && m.age >= 0 && Number.isInteger(m.fresh_for) && m.fresh_for > 0 && Number.isInteger(m.valid_for) && m.valid_for >= m.fresh_for && m.age < m.valid_for;
    }
    function elapsed(entry) {
        return Math.max(0, clock() - entry.since, Date.now() - entry.wall) / 1000;
    }
    function relative(age) {
        const n = Math.floor(Math.max(0, age) / 60);
        return n === 0 ? __("less than 1 minute ago", 'the-gathering-bell') : sprintf(_n('%d minute ago', '%d minutes ago', n, 'the-gathering-bell'), n);
    }
    function expire(root) {
        if (root.dataset.gatheringBellExpired === '1') return;
        root.dataset.gatheringBellExpired = '1';
        root.querySelector('.gathering-bell-coverage')?.remove();
        const focused = document.activeElement;
        const restoreFocus = focused && root.contains(focused) && !!focused.closest('.gathering-bell-live-results, .gathering-bell-agenda, .gathering-bell-event-dialog, .gathering-bell-calendar-mount, .gathering-bell-period');
        const results = root.querySelector('.gathering-bell-live-results');
        if (results) results.replaceChildren();
        const list = root.querySelector('.gathering-bell-server-list > ul.gathering-bell-agenda, .gathering-bell-calendar-fallback > ul.gathering-bell-agenda');
        if (list) list.remove();
        // Server-rendered fallback markup may also contain event information.
        const fallback = root.querySelector('.gathering-bell-calendar-fallback:not(.gathering-bell-live-fallback)');
        if (fallback) fallback.replaceChildren();
        const dialog = root.querySelector('.gathering-bell-event-dialog');
        if (dialog) {
            if (dialog.open) dialog.close();
            dialog.querySelectorAll('.gathering-bell-event-title, .gathering-bell-event-date, .gathering-bell-event-location').forEach(el => { el.textContent = ''; });
        }
        root.dispatchEvent(new CustomEvent('gathering-bell-expired'));
        const source = root.querySelector('.gathering-bell-calendar-data');
        // Do not remove the dynamic source configuration needed for recovery.
        if (source && !root.querySelector('.gathering-bell-live-status')) source.remove();
        const status = root.querySelector('.gathering-bell-live-status');
        if (status) {
            status.textContent = __("Calendar temporarily unavailable. Try again.", 'the-gathering-bell');
            status.hidden = false;
            const retry = root.querySelector('.gathering-bell-live-retry');
            if (retry) retry.hidden = false;
            const link = root.querySelector('.gathering-bell-live-fallback');
            if (link) link.hidden = false;
            root.setAttribute('aria-busy', 'false');
        } else {
            const mount = root.querySelector('.gathering-bell-calendar-mount');
            if (mount) { mount.hidden = true; mount.replaceChildren(); }
            const msg = document.createElement('p');
            msg.setAttribute('role', 'status');
            msg.textContent = __("Information has expired. Refresh the page.", 'the-gathering-bell');
            root.prepend(msg);
        }
        if (restoreFocus && (!focused.isConnected || focused.closest('dialog:not([open])') || focused.closest('[hidden]'))) {
            const retry = root.querySelector('.gathering-bell-live-retry:not([hidden])');
            if (retry) retry.focus({preventScroll:true});
            else { root.tabIndex=-1; root.focus({preventScroll:true}); }
        }
    }
    function draw(el) {
        const entry = snapshots.get(el);
        if (!entry) return;
        const {opts, meta, initialAge, root} = entry;
        const age = meta ? initialAge + elapsed(entry) : 0;
        const state = !meta ? 'unavailable' : age >= meta.valid_for ? 'expired' : age >= meta.fresh_for ? 'stale' : 'fresh';
        if (state === 'expired') expire(root);
        let date = '', status = '';
        if (opts.atualizacao === 'sim') {
            if (!meta) date = __("Last synchronization date unavailable.", 'the-gathering-bell');
            else {
                const rel = relative(age);
                date = opts.formato_atualizacao === 'relativo' ? sprintf(__('Updated %s', 'the-gathering-bell'), rel) : sprintf(__('Last synchronization: %s', 'the-gathering-bell'), meta.label) + (opts.formato_atualizacao === 'ambos' ? ' (' + rel + ')' : '');
            }
        }
        if (opts.estado === 'sim') status = {fresh: __("Information up to date.", 'the-gathering-bell'), stale: __("Awaiting calendar update.", 'the-gathering-bell'), expired: __("Information has expired. Refresh the page.", 'the-gathering-bell'), unavailable: __("Update status unavailable.", 'the-gathering-bell')}[state];
        el.dataset.state = state;
        const dateEl = el.querySelector('.gathering-bell-freshness-date'), stateEl = el.querySelector('.gathering-bell-freshness-state');
        if (dateEl.textContent !== date) dateEl.textContent = date;
        if (stateEl.textContent !== status) stateEl.textContent = status;
        el.hidden = opts.atualizacao !== 'sim' && opts.estado !== 'sim';
    }
    function update(root, meta, delay = 0, server = false) {
        const el = root.querySelector('.gathering-bell-freshness');
        if (!el) return false;
        try {
            const opts = JSON.parse(el.dataset.options);
            let initialAge = valid(meta) ? meta.age + Math.max(0, delay) : 0;
            // Server HTML may itself have been cached or restored from browser history.
            if (server && valid(meta)) initialAge = Math.max(initialAge, (Date.now() - Date.parse(meta.at)) / 1000);
            snapshots.set(el, {opts, meta: valid(meta) ? meta : null, initialAge, since: clock(), wall: Date.now(), root});
            if (valid(meta) && initialAge < meta.valid_for) delete root.dataset.gatheringBellExpired;
            draw(el);
            return valid(meta) && initialAge < meta.valid_for;
        } catch (_) { el.hidden = true; return false; }
    }
    function start() {
        document.querySelectorAll('.gathering-bell-freshness').forEach(el => {
            try {
                const root = el.closest('.gathering-bell-server-list, .gathering-bell-calendar, .gathering-bell-live-list');
                // Dynamic metadata arrives with the event response, not in HTML.
                if (!root || root.querySelector('.gathering-bell-live-status')) return;
                const meta = JSON.parse(el.dataset.snapshot);
                if (meta ? !update(root, meta, 0, true) : !!root.querySelector('ul.gathering-bell-agenda, .gathering-bell-calendar-data')) expire(root);
            } catch (_) {
                const root = el.closest('.gathering-bell-server-list, .gathering-bell-calendar');
                if (root) expire(root);
            }
        });
    }
    function tick() { document.querySelectorAll('.gathering-bell-freshness').forEach(draw); }
    window.GatheringBellFreshness = {update, valid, expire};
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true}); else start();
    setInterval(tick, 1000);
    document.addEventListener('visibilitychange', tick);
    window.addEventListener('pageshow', tick);
    window.addEventListener('focus', tick);
})();
