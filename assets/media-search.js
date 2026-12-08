/**
 * Quickbar – live search in the media pool and the linkmap (REDAXO 5).
 *
 * The media pool search field (#be_search-media-name with data-qn-media) shows results while typing, without input
 * the recently edited media. Opened from a media or link field (opener), every result has "select" – it calls the
 * functions of the core in the popup (selectMedia/selectMedialist, insertLink). Also works in content loaded later
 * via PJAX (rex:ready).
 */
(() => {
    'use strict';

    const DEBOUNCE = 120;
    let counter = 0;

    const el = (tag, attrs = {}, ...children) => {
        const node = document.createElement(tag);
        for (const [k, v] of Object.entries(attrs)) {
            if (v === null || v === undefined || v === false) {
                continue;
            }
            if (k === 'class') {
                node.className = v;
            } else if (k === 'text') {
                node.textContent = v;
            } else {
                node.setAttribute(k, v === true ? '' : v);
            }
        }
        node.append(...children.filter((c) => c !== null && c !== undefined));
        return node;
    };

    const highlight = (text, term) => {
        const span = el('span');
        const i = term ? text.toLowerCase().indexOf(term.toLowerCase()) : -1;
        if (i < 0) {
            span.textContent = text;
            return span;
        }
        span.append(text.slice(0, i), el('mark', { text: text.slice(i, i + term.length) }), text.slice(i + term.length));
        return span;
    };

    const init = (input) => {
        if (input.dataset.qnReady) {
            return;
        }
        input.dataset.qnReady = '1';
        const cfg = JSON.parse(input.dataset.qnMedia);
        const t = cfg.i18n;
        const id = 'qn-media-' + (++counter);

        // inside the media pool's <search> element so that clicks reach the core overlay
        const panel = el('div', { class: 'qn-media-panel', id, popover: 'manual' });
        const list = el('div', { class: 'qn-media-list', role: 'listbox', id: id + '-list', 'aria-label': t.results });
        panel.append(list);
        (input.closest('search') || input.parentElement).append(panel);
        input.setAttribute('aria-controls', id + '-list');

        let rows = [];
        let active = -1;
        let timer = 0;
        let controller = null;

        const place = () => {
            const r = input.closest('.rex-input-group')?.getBoundingClientRect() ?? input.getBoundingClientRect();
            const width = Math.max(r.width, Math.min(420, window.innerWidth - 16));
            const left = Math.max(8, Math.min(r.right - width, window.innerWidth - width - 8));
            // CSSOM, no style attribute in the markup (CSP)
            panel.style.top = Math.round(r.bottom + 4) + 'px';
            panel.style.left = Math.round(left) + 'px';
            panel.style.width = Math.round(width) + 'px';
        };

        const open = () => {
            if (!panel.matches(':popover-open')) {
                place();
                panel.showPopover();
                input.setAttribute('aria-expanded', 'true');
            }
        };

        const close = () => {
            if (panel.matches(':popover-open')) {
                panel.hidePopover();
            }
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        };

        const select = (i) => {
            rows[active]?.classList.remove('is-active');
            rows[active]?.querySelector('[role="option"]')?.setAttribute('aria-selected', 'false');
            active = i;
            const row = rows[active];
            if (!row) {
                input.removeAttribute('aria-activedescendant');
                return;
            }
            const option = row.querySelector('[role="option"]');
            row.classList.add('is-active');
            option.setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', option.id);
            row.scrollIntoView({ block: 'nearest' });
        };

        const render = (data, term) => {
            rows = [];
            active = -1;
            list.replaceChildren(el('div', { class: 'qn-media-head', role: 'presentation', text: data.recent ? t.recent : t.results }));
            data.items.forEach((item, i) => {
                const thumb = item.thumbnail
                    ? el('img', { src: item.thumbnail, alt: '', loading: 'lazy', decoding: 'async' })
                    : el('i', { class: item.icon || 'rex-icon rex-icon-media', 'aria-hidden': 'true' });
                // as in the palette: the option is the link itself, "select" next to it is hidden from screen
                // readers – ↵ selects in picker mode
                const row = el('div', { class: 'qn-media-row', role: 'none' },
                    el('a', { class: 'qn-media-link', href: item.url, tabindex: '-1', role: 'option', id: id + '-o' + i, 'aria-selected': 'false' },
                        el('span', { class: 'qn-media-thumb' }, thumb),
                        el('span', { class: 'qn-media-text' },
                            el('span', { class: 'qn-media-title' }, highlight(item.title, term)),
                            el('span', { class: 'qn-media-meta' }, highlight(item.meta, term)),
                        ),
                    ),
                    item.pick ? el('button', {
                        type: 'button',
                        class: 'btn btn-xs btn-select qn-media-pick',
                        'data-pick': item.pick,
                        'data-pick-label': item.pickLabel || item.title,
                        tabindex: '-1',
                        'aria-hidden': 'true',
                        text: t.pick,
                    }) : null,
                );
                row.addEventListener('pointermove', () => active !== i && select(i));
                rows.push(row);
                list.append(row);
            });
            if (!rows.length) {
                list.append(el('p', { class: 'qn-media-empty', text: t.empty }));
            }
            open();
        };

        const choose = (value, label) => {
            if (cfg.linkmap) {
                if (typeof window.insertLink === 'function') {
                    window.insertLink(value, label);
                }
            } else if (cfg.opener.startsWith('REX_MEDIALIST_') && typeof window.selectMedialist === 'function') {
                window.selectMedialist(value);
            } else if (typeof window.selectMedia === 'function') {
                window.selectMedia(value, label);
            }
        };

        const run = async () => {
            const term = input.value.trim();
            controller?.abort();
            controller = new AbortController();
            const params = new URLSearchParams({ q: term });
            if (cfg.types) {
                params.set('types', cfg.types);
            }
            if (cfg.opener) {
                params.set('opener', cfg.opener);
            }
            if (cfg.language) {
                params.set(cfg.languageParam || 'language', cfg.language);
            }
            try {
                const res = await fetch(cfg.url + '&' + params, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: controller.signal });
                if (res.ok && document.activeElement === input) {
                    render(await res.json(), term);
                }
            } catch {
                // aborted or unreachable – the regular search remains
            }
        };

        const schedule = (delay = DEBOUNCE) => {
            clearTimeout(timer);
            timer = setTimeout(run, delay);
        };

        input.addEventListener('focus', () => schedule(0));
        input.addEventListener('input', () => schedule());
        input.addEventListener('blur', () => {
            // wait for a click in the list
            setTimeout(() => {
                if (!panel.contains(document.activeElement)) {
                    close();
                }
            }, 150);
        });
        input.addEventListener('keydown', (e) => {
            const isOpen = panel.matches(':popover-open');
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) {
                    schedule(0);
                    return;
                }
                if (rows.length) {
                    const step = e.key === 'ArrowDown' ? 1 : -1;
                    select((active + step + rows.length) % rows.length);
                }
            } else if (e.key === 'Enter' && isOpen && rows[active]) {
                // chosen result: select (picker mode) or open; otherwise regular search
                e.preventDefault();
                const row = rows[active];
                (row.querySelector('.qn-media-pick') || row.querySelector('.qn-media-link')).click();
                close();
            } else if (e.key === 'Escape' && isOpen) {
                e.preventDefault();
                e.stopPropagation();
                close();
            }
        });
        // "select": hand the choice to the field that opened the popup (functions of the core)
        list.addEventListener('click', (e) => {
            const pick = e.target.closest('.qn-media-pick');
            if (pick) {
                e.preventDefault();
                choose(pick.dataset.pick, pick.dataset.pickLabel);
            }
            // close the list once something was chosen in it
            if (e.target.closest('a, button')) {
                setTimeout(close, 0);
            }
        });
        list.addEventListener('pointerdown', (e) => e.preventDefault()); // focus stays in the field
        window.addEventListener('resize', () => panel.matches(':popover-open') && place());
        window.addEventListener('scroll', () => panel.matches(':popover-open') && place(), { passive: true });
    };

    // paging in the detail view: ← / → – not while typing, in overlays the topmost one
    document.addEventListener('keydown', (e) => {
        if ((e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') || e.metaKey || e.ctrlKey || e.altKey || e.shiftKey || e.defaultPrevented) {
            return;
        }
        if (e.target.closest?.('input, textarea, select, [contenteditable=""], [contenteditable="true"], [role="tree"], [role="listbox"], .rex-select')) {
            return;
        }
        const scope = [...document.querySelectorAll('dialog[open]')].pop() || document;
        if (scope !== document && !scope.querySelector('.qn-media-pager')) {
            return;
        }
        const link = scope.querySelector('.qn-media-pager [data-qn-pager="' + (e.key === 'ArrowLeft' ? 'prev' : 'next') + '"]');
        if (link) {
            e.preventDefault();
            link.click();
        }
    });

    // media pool (core search field) and linkmap (own search field) – same live search, different API
    const scan = (root = document) => root.querySelectorAll?.('input[data-qn-media]').forEach(init);

    scan();
    // REDAXO 5 triggers rex:ready with jQuery (after PJAX loads) – not a DOM event
    if (window.jQuery) {
        window.jQuery(document).on('rex:ready', (e, container) => scan(container?.[0] || document));
    }
})();
