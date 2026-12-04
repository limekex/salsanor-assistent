/** Connect Show shortcuts to the configured CSS trigger or existing opener. */
export function connectShortcuts(panel, close, reopen = () => {}) {
    const button = panel.querySelector('[data-shortcuts-open]');
    if (!button || panel.dataset.shortcutsEnabled !== 'true') return;
    button.hidden = false;
    const status = panel.querySelector('[data-shortcuts-status]');
    const strings = JSON.parse(panel.dataset.strings || '{}');
    const raw = (panel.dataset.shortcutsSelector || '').trim() || '.AppMenu';
    // Keep previously saved bare class/ID names working, but respect explicit . and #.
    const normalize = value => /^[\w-]+$/.test(value) ? `.${value}, #${value}` : value;
    const selector = normalize(raw);
    const launcher = panel.querySelector('.sa-launcher');
    const launcherLabel = launcher?.getAttribute('aria-label');
    const launcherControls = launcher?.getAttribute('aria-controls');
    const baseZ = parseInt(getComputedStyle(panel).zIndex, 10) || 99990;
    let target, avada, menu, watched, closing, pending, ambiguous = false, suspended = false, returnFocus = false, pressInside = false, old = [];
    const hiddenOpeners = new Set();
    const menuObserver = new MutationObserver(syncMenu);

    // PHP also supplies simple classes in the original HTML, before Avada binds
    // its direct listeners. This covers older cached markup and delegated handlers.
    if (/^(?:\.[A-Za-z_][\w-]*)+$/.test(raw)) button.classList.add(...raw.slice(1).split('.'));
    else if (/^[A-Za-z_][\w-]*$/.test(raw)) button.classList.add(raw);
    else if (/^#[A-Za-z_][\w-]*$/.test(raw) && !document.getElementById(raw.slice(1))) button.id = raw.slice(1);

    function matches(node, query) {
        try { return node.matches(query); } catch { return false; }
    }
    function clearPending() {
        clearTimeout(pending?.timer); pending = undefined;
    }
    function activeMenu() {
        return menu?.isConnected && menu.classList.contains('awb-show') ? menu : null;
    }
    function syncMenu() {
        const active = activeMenu();
        panel.classList.toggle('sa-shortcuts-open', !!active);
        if (menu) {
            menu.id ||= 'sa-shortcuts-menu-' + menu.dataset.id;
            button.setAttribute('aria-controls', menu.id);
            button.setAttribute('aria-expanded', String(!!active));
        } else {
            button.removeAttribute('aria-controls'); button.removeAttribute('aria-expanded');
        }
        if (active) {
            clearPending();
            if (status?.textContent) status.textContent = '';
            const z = Math.max(baseZ, parseInt(getComputedStyle(active).zIndex, 10) || 0) + 1;
            panel.style.setProperty('--sa-shortcuts-z', z);
            launcher?.setAttribute('aria-label', strings.closeShortcuts || 'Close shortcuts');
            launcher?.setAttribute('aria-controls', active.id);
            launcher?.setAttribute('aria-expanded', 'true');
        } else {
            panel.style.removeProperty('--sa-shortcuts-z');
            if (launcherLabel === null) launcher?.removeAttribute('aria-label');
            else if (launcherLabel !== undefined) launcher?.setAttribute('aria-label', launcherLabel);
            if (launcherControls) launcher?.setAttribute('aria-controls', launcherControls);
            launcher?.setAttribute('aria-expanded', String(!!panel.querySelector('.sa-dialog')?.open));
            closing = undefined;
            if (returnFocus) launcher?.focus({ preventScroll: true });
            returnFocus = false;
        }
    }
    function closeMenu(focusLauncher) {
        const active = activeMenu();
        if (!active || typeof window.awbOffCanvas?.close_off_canvas !== 'function') return;
        returnFocus ||= focusLauncher;
        if (closing === active || active.querySelector('.awb-off-canvas.is-closing')) return;
        closing = active;
        window.awbOffCanvas.close_off_canvas(active.dataset.id);
        syncMenu();
    }
    function refresh() {
        if (suspended) return;
        try {
            old = [...document.querySelectorAll(selector)].filter(n => n instanceof HTMLElement && !panel.contains(n) && !n.contains(panel)
                && !n.matches('.awb-off-canvas-wrap,script,style') && !n.matches(':disabled,[aria-disabled="true"]'));
        } catch { old = []; }
        // Desktop/mobile Avada layouts often contain two equivalent openers.
        target = old.find(n => n.getClientRects().length && getComputedStyle(n).visibility !== 'hidden') || old[0] || null;
        const wraps = [...document.querySelectorAll('.awb-off-canvas-wrap[data-id]')];
        const candidates = wraps.filter(node => {
            const config = window['off_canvas_' + node.dataset.id];
            const configured = typeof config?.on_click_element === 'string' ? config.on_click_element.trim() : '';
            if (!configured || !['yes', 'true', true, 1].includes(config?.on_click)) return false;
            const trigger = normalize(configured);
            return configured === raw || trigger === selector || matches(button, trigger) || old.some(n => matches(n, trigger));
        });
        ambiguous = candidates.length > 1;
        avada = candidates.length === 1 && typeof window.awbOffCanvas?.open_off_canvas === 'function' ? candidates[0].dataset.id : null;
        const newlyOpened = pending ? wraps.filter(n => n.classList.contains('awb-show') && !pending.before.has(n)) : [];
        menu = candidates.length === 1 ? candidates[0] : newlyOpened.length === 1 ? newlyOpened[0] : activeMenu();
        if (watched !== menu) {
            menuObserver.disconnect(); watched = menu;
            if (menu) menuObserver.observe(menu, { attributes: true, attributeFilter: ['class'] });
        }
        syncMenu();
        // Some deferred Avada bundles initialize in response to this first click.
        // Once their configuration appears, complete that same user request once.
        if (pending?.retryWhenReady && avada && !activeMenu()) {
            const attempt = pending, id = avada;
            attempt.retryWhenReady = false;
            setTimeout(() => {
                if (pending !== attempt || activeMenu()) return;
                try { window.awbOffCanvas.open_off_canvas(id, false); refresh(); }
                catch { unavailable(true); }
            }, 0);
        }
        const replace = (target || avada) && panel.dataset.shortcutsReplace === 'true';
        for (const opener of hiddenOpeners) if (!replace || !old.includes(opener)) { opener.classList.remove('sa-replaced-shortcut'); hiddenOpeners.delete(opener); }
        if (replace) for (const opener of old) { opener.classList.add('sa-replaced-shortcut'); hiddenOpeners.add(opener); }
    }
    function unavailable(restore = false) {
        clearPending();
        if (restore) { reopen(); button.focus({ preventScroll: true }); }
        if (status) status.textContent = strings.shortcutsUnavailable;
    }
    function watchOpening(reportFailure = true, retryWhenReady = false) {
        clearPending();
        const attempt = pending = { before: new Set(document.querySelectorAll('.awb-off-canvas-wrap.awb-show')), retryWhenReady };
        attempt.timer = setTimeout(() => {
            refresh();
            if (pending === attempt) {
                if (reportFailure) unavailable(true);
                else clearPending();
            }
        }, 1500);
    }
    const observer = new MutationObserver(records => {
        if (records.some(r => r.type === 'childList' || r.target.matches('.awb-off-canvas-wrap'))) refresh();
    });
    // Watch menu visibility as well as late-rendered content; ignore our own ARIA/style changes.
    observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] }); refresh();
    document.addEventListener('pointerdown', event => {
        pressInside = !!activeMenu()?.querySelector('.awb-off-canvas')?.contains(event.target);
    }, true);
    document.addEventListener('click', event => {
        const active = activeMenu();
        if (!active) return;
        if (launcher?.contains(event.target)) {
            event.preventDefault(); event.stopImmediatePropagation(); closeMenu(true); return;
        }
        const content = active.querySelector('.awb-off-canvas');
        if (!content || content.contains(event.target)) return;
        if (event.detail > 0 && pressInside) {
            if (active.contains(event.target)) event.stopPropagation();
            return;
        }
        if (button.contains(event.target) || old.some(opener => opener.contains(event.target))) return;
        closeMenu(active.contains(event.target));
        if (active.contains(event.target)) event.stopPropagation();
    }, true);
    button.addEventListener('click', event => {
        refresh();
        if (status) status.textContent = '';
        if (ambiguous) {
            event.preventDefault(); event.stopImmediatePropagation(); unavailable(); return;
        }
        if (target || avada) {
            // The button may also match Avada's selector: choose one opening path.
            event.preventDefault(); event.stopImmediatePropagation();
            const opener = target, id = avada;
            close();
            watchOpening(!!id);
            requestAnimationFrame(() => {
                try {
                    if (id && typeof window.awbOffCanvas?.open_off_canvas === 'function') window.awbOffCanvas.open_off_canvas(id, false);
                    else if (opener?.isConnected) opener.click();
                    else { unavailable(true); return; }
                    refresh();
                } catch { unavailable(true); }
            });
        } else if (matches(button, selector)) {
            // Let native/delegated handlers receive this real user click. Closing
            // the help dialog first prevents its top layer from covering the menu.
            close(); watchOpening(true, true); queueMicrotask(refresh);
        } else {
            event.preventDefault(); event.stopImmediatePropagation(); unavailable();
        }
    }, true);
    panel.addEventListener('panel_opened', clearPending);
    window.addEventListener('load', refresh);
    window.addEventListener('pagehide', () => {
        suspended = true; clearPending(); observer.disconnect(); menuObserver.disconnect(); watched = undefined;
        for (const opener of hiddenOpeners) opener.classList.remove('sa-replaced-shortcut'); hiddenOpeners.clear();
    });
    window.addEventListener('pageshow', () => {
        suspended = false; observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] }); refresh();
    });
    for (const delay of [500, 1500, 4000]) setTimeout(refresh, delay);
}
