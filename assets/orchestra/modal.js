/** Long press, five quick clicks, or the help-panel music button reveal the orchestra. */
export function connectOrchestra(panel, options = {}) {
    const figure = panel.querySelector('[data-figure]');
    if (!figure || typeof HTMLDialogElement === 'undefined') return;
    const language = ['en','es'].includes(panel.lang.split('-')[0]) ? panel.lang.split('-')[0] : 'nb';
    const text = language === 'es' ? { title: 'La orquesta rítmica de SalsaNor', close: 'Cerrar la orquesta', loading: 'Preparando la orquesta…', error: 'No se pudo cargar la orquesta. Cierra y vuelve a intentarlo.' } : language === 'en' ? { title: 'The SalsaNor rhythm orchestra', close: 'Close orchestra', loading: 'Getting the orchestra ready …', error: 'The orchestra could not load. Close and try again.' } : { title: 'SalsaNors rytmeorkester', close: 'Lukk orkesteret', loading: 'Gjør orkesteret klart …', error: 'Orkesteret kunne ikke lastes. Lukk og prøv igjen.' };
    const screenText = language === 'es' ? { label: 'Pantalla completa', enter: 'Ver la orquesta en pantalla completa', exit: 'Salir de pantalla completa' } : language === 'en' ? { label: 'Fullscreen', enter: 'Show orchestra in fullscreen', exit: 'Exit fullscreen' } : { label: 'Fullskjerm', enter: 'Vis orkesteret i fullskjerm', exit: 'Avslutt fullskjerm' };
    if (!document.querySelector('[data-orchestra-style]')) {
        const link = document.createElement('link'); link.rel = 'stylesheet'; link.href = new URL('./orchestra.css?v=0.10.3', import.meta.url); link.dataset.orchestraStyle = ''; document.head.append(link);
    }
    let id = 1;
    while (document.getElementById('sa-orchestra-title-' + id) || document.getElementById('sa-orchestra-screen-' + id)) id++;
    const dialog = document.createElement('dialog'); dialog.className = 'sa-orchestra-dialog'; dialog.setAttribute('aria-labelledby', 'sa-orchestra-title-' + id);
    const header = document.createElement('header'), heading = document.createElement('h2'), closeButton = document.createElement('button');
    heading.id = 'sa-orchestra-title-' + id; heading.textContent = text.title; closeButton.type = 'button'; closeButton.className = 'sa-orchestra-close'; closeButton.textContent = '×'; closeButton.setAttribute('aria-label', text.close);
    // A dialog itself cannot request fullscreen. Its inner shell keeps the title,
    // close button and all player controls together in the fullscreen top layer.
    const shell = document.createElement('div'); shell.className = 'sa-orchestra-shell'; shell.id = 'sa-orchestra-screen-' + id;
    const actions = document.createElement('div'); actions.className = 'sa-orchestra-window-actions';
    const fullscreenButton = document.createElement('button'); fullscreenButton.type = 'button'; fullscreenButton.className = 'sa-orchestra-fullscreen';
    fullscreenButton.setAttribute('aria-label', screenText.label); fullscreenButton.setAttribute('aria-controls', shell.id); fullscreenButton.setAttribute('aria-pressed', 'false'); fullscreenButton.title = screenText.enter;
    fullscreenButton.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></svg>';
    const body = document.createElement('div'); body.className = 'sa-orchestra-player'; actions.append(fullscreenButton, closeButton); header.append(heading, actions); shell.append(header, body); dialog.append(shell); panel.append(dialog);
    let player, openGeneration = 0, previousFocus, wasOpen = false, holdTimer, clickTimer, clicks = 0, pointer, suppressUntil = 0, forwarding = false;
    let screenMode = '', screenGeneration = 0, screenBusy = false, wantExpanded = false, explicitExit = false, escapeGuardUntil = 0;
    const fullscreenElement = () => document.fullscreenElement || document.webkitFullscreenElement;
    const ownFullscreen = () => fullscreenElement() === shell;
    function setScreenMode(mode) {
        screenMode = mode;
        shell.classList.toggle('is-fullscreen', !!mode); dialog.classList.toggle('is-fullscreen', !!mode);
        fullscreenButton.setAttribute('aria-pressed', String(!!mode)); fullscreenButton.title = mode ? screenText.exit : screenText.enter;
        fullscreenButton.querySelector('path').setAttribute('d', mode ? 'M3 8h5V3m8 0v5h5M8 21v-5H3m13 5v-5h5' : 'M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5');
        player?.resize();
    }
    function cancelScreenRequest() {
        // fullscreenchange/cancel can arrive before requestFullscreen settles.
        // Invalidate that result and unlock controls even if its promise is delayed.
        wantExpanded = false; screenGeneration++; screenBusy = false; fullscreenButton.disabled = false;
    }
    async function leaveFullscreen(restoreFocus = true) {
        cancelScreenRequest(); explicitExit = true;
        if (ownFullscreen()) {
            try { await (document.exitFullscreen || document.webkitExitFullscreen).call(document); } catch { /* Keep a usable exit control if the browser refuses. */ }
        }
        if (!ownFullscreen()) setScreenMode('');
        if (restoreFocus && dialog.open) fullscreenButton.focus({ preventScroll: true });
    }
    async function toggleFullscreen() {
        if (screenBusy || !dialog.open) return;
        if (screenMode || ownFullscreen()) { await leaveFullscreen(); return; }
        const generation = ++screenGeneration; screenBusy = true; wantExpanded = true; explicitExit = false; fullscreenButton.disabled = true;
        try {
            if (!fullscreenElement() && shell.requestFullscreen && document.fullscreenEnabled !== false) await shell.requestFullscreen({ navigationUI: 'hide' });
            else if (!fullscreenElement() && shell.webkitRequestFullscreen && document.webkitFullscreenEnabled !== false) await shell.webkitRequestFullscreen();
            if (generation === screenGeneration && dialog.open) setScreenMode(ownFullscreen() ? 'native' : 'window');
        } catch {
            if (generation === screenGeneration && dialog.open) setScreenMode('window');
        } finally {
            if (generation === screenGeneration) { screenBusy = false; fullscreenButton.disabled = false; if (dialog.open) fullscreenButton.focus({ preventScroll: true }); }
            if (!wantExpanded && ownFullscreen()) void leaveFullscreen(false);
        }
    }
    function screenChanged() {
        if (ownFullscreen()) {
            if (wantExpanded && dialog.open) setScreenMode('native');
            else void leaveFullscreen(false);
        } else if (screenMode === 'native') {
            // Escape can produce both fullscreenchange and dialog cancel in a browser.
            if (!explicitExit) escapeGuardUntil = performance.now() + 250;
            cancelScreenRequest(); setScreenMode('');
            if (dialog.open) fullscreenButton.focus({ preventScroll: true });
        }
    }
    fullscreenButton.onclick = toggleFullscreen;
    document.addEventListener('fullscreenchange', screenChanged); document.addEventListener('webkitfullscreenchange', screenChanged);
    function clearGesture() { clearTimeout(holdTimer); clearTimeout(clickTimer); clicks = 0; pointer = undefined; }
    async function open() {
        clearGesture(); if (dialog.open) return;
        previousFocus = document.activeElement; wasOpen = true; const generation = ++openGeneration;
        dialog.showModal(); closeButton.focus();
        const loading = document.createElement('p'); loading.className = 'sa-loading'; loading.setAttribute('role', 'status'); loading.textContent = text.loading; body.replaceChildren(loading);
        panel.dispatchEvent(new CustomEvent('orchestra_opened'));
        try {
            const { createPlayer } = await import('./player.js?v=0.10.3');
            if (!dialog.open || generation !== openGeneration) return;
            player = createPlayer(body, { ...options, language, season: figure.dataset.season });
            await player.ready;
        } catch { if (dialog.open && generation === openGeneration) { player?.destroy(); player = undefined; body.textContent = text.error; } }
    }
    function finished() {
        if (!wasOpen || dialog.open) return;
        wasOpen = false; const generation = ++openGeneration, returnFocus = previousFocus;
        player?.destroy(); player = undefined; clearGesture();
        const restoreFocus = () => { if (!dialog.open && generation === openGeneration && returnFocus?.isConnected) returnFocus.focus({ preventScroll: true }); };
        // Leaving native fullscreen may move focus after dialog.close() has returned.
        screenBusy = false; fullscreenButton.disabled = false; void leaveFullscreen(false).then(restoreFocus); setScreenMode('');
        panel.dispatchEvent(new CustomEvent('orchestra_closed'));
        restoreFocus();
    }
    function close() { if (dialog.open) dialog.close(); finished(); }
    closeButton.onclick = close; dialog.addEventListener('close', finished);
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        if (screenMode || ownFullscreen()) void leaveFullscreen();
        else if (performance.now() >= escapeGuardUntil) close();
    });
    let backdrop = false;
    const outside = e => { const r = dialog.getBoundingClientRect(); return e.target === dialog && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom); };
    dialog.addEventListener('pointerdown', e => { backdrop = outside(e); });
    dialog.addEventListener('click', e => { if (backdrop && outside(e)) close(); backdrop = false; });
    dialog.addEventListener('keydown', event => {
        if (event.key !== 'Tab') return;
        const controls = [...dialog.querySelectorAll('button:enabled,input:enabled')].filter(n => n.getClientRects().length);
        const first = controls[0], last = controls.at(-1);
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    panel.querySelectorAll('[data-orchestra-open]').forEach(button => { button.hidden = false; button.addEventListener('click', open); });
    figure.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        clearTimeout(holdTimer); pointer = { id: event.pointerId, x: event.clientX, y: event.clientY };
        holdTimer = setTimeout(() => { suppressUntil = performance.now() + 1200; void open(); }, 850);
    });
    window.addEventListener('pointermove', event => {
        if (pointer?.id === event.pointerId && Math.hypot(event.clientX - pointer.x, event.clientY - pointer.y) > 12) { clearTimeout(holdTimer); pointer = undefined; }
    }, { passive: true });
    for (const type of ['pointerup', 'pointercancel']) window.addEventListener(type, () => { clearTimeout(holdTimer); pointer = undefined; });
    figure.addEventListener('contextmenu', event => { if (pointer || performance.now() < suppressUntil) event.preventDefault(); });
    figure.addEventListener('click', event => {
        if (forwarding) return;
        // Hold the single-click action briefly so five taps do not move the figure midway.
        event.preventDefault(); event.stopImmediatePropagation(); clearTimeout(clickTimer);
        if (performance.now() < suppressUntil) return;
        if (++clicks >= 5) { suppressUntil = performance.now() + 400; void open(); return; }
        clickTimer = setTimeout(() => { clicks = 0; forwarding = true; try { figure.click(); } finally { forwarding = false; } }, 350);
    }, true);
    panel.addEventListener('keydown', event => {
        if (event.altKey && event.shiftKey && event.code === 'KeyM') { event.preventDefault(); void open(); }
    });
    panel.addEventListener('appearance_changed', e => player?.setSeason(e.detail.season));
    panel.addEventListener('orchestra_open', open);
    document.addEventListener('visibilitychange', () => { if (document.hidden) clearGesture(); });
    window.addEventListener('pagehide', () => { clearGesture(); close(); });
    return { open, close, dialog, get player() { return player; } };
}
