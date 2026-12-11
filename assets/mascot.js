import { seasons } from './season-catalog.js?v=0.12.4';
const loadAnimatedAdapter = () => import('./rive/adapter.js?v=0.12.4');
const props = Object.fromEntries(Object.entries(seasons).map(([key, value]) => [key, value.asset]));
const figures = new Set(['Guiro', 'Sving', 'Conga', 'Campana', 'Piano', 'Kontrabass', 'Timbales', 'Bongos', 'Maracas', 'Mikrofon']);

export function connectMascot(panel) {
    const host = panel.querySelector('[data-figure]');
    if (!host) return;
    const still = host.querySelector('[data-mascot-still]');
    const prop = host.querySelector('[data-mascot-prop]');
    const mute = panel.querySelector('[data-mascot-sound]');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let controller, adapter, appearanceRequest, refreshTimer, expiryTimer, clockAnchor;
    let seasonDeadline = Number(panel.dataset.seasonExpiresAt) * 1000 || null;
    let expiredThrough = 0;
    let suspended = false, pending = new Map();
    still.addEventListener('error', () => { still.hidden = true; });
    still.addEventListener('load', () => { still.hidden = false; });
    prop?.addEventListener('error', () => { prop.hidden = true; });
    if (still.complete && !still.naturalWidth) still.hidden = true;

    function serverNow() {
        if (!clockAnchor) return Date.now();
        return clockAnchor.server + Math.max(0, Date.now() - clockAnchor.wall, performance.now() - clockAnchor.monotonic);
    }

    function setSeason(season) {
        host.dataset.season = Object.hasOwn(props, season) ? season : '';
        if (prop) {
            prop.hidden = !host.dataset.season;
            if (prop.hidden) prop.removeAttribute('src');
            else { prop.dataset.composite = ''; prop.src = new URL(`./figures/seasonal/${host.dataset.figure}-${host.dataset.season}.webp?v=0.12.4`, import.meta.url); }
        }
        adapter?.handle('season_changed', { season: host.dataset.season });
        panel.dispatchEvent(new CustomEvent('appearance_changed', { detail: { figure: host.dataset.figure, season: host.dataset.season } }));
    }

    function expireSeason() {
        if (!seasonDeadline || serverNow() < seasonDeadline) return false;
        expiredThrough = Math.max(expiredThrough, seasonDeadline);
        seasonDeadline = null;
        setSeason('');
        return true;
    }

    function scheduleExpiry() {
        clearTimeout(expiryTimer);
        if (expireSeason() || !seasonDeadline || suspended) return;
        expiryTimer = setTimeout(() => {
            if (expireSeason()) void refreshAppearance();
            else scheduleExpiry();
        }, Math.min(2147483647, Math.max(1, seasonDeadline - serverNow())));
    }

    function stop() {
        controller?.abort();
        controller = undefined;
        pending.clear();
        const current = adapter;
        adapter = undefined;
        delete host.dataset.animated;
        mute.hidden = true;
        current?.destroy();
    }

    async function start() {
        expireSeason();
        if (suspended || panel.hidden || document.hidden || reducedMotion.matches || panel.dataset.motionPaused === 'true' || controller) return;
        const session = new AbortController();
        controller = session;
        try {
            const module = await loadAnimatedAdapter();
            if (session.signal.aborted) return;
            const next = await module.mount(host, { signal: session.signal });
            if (session.signal.aborted) { next.destroy(); return; }
            adapter = next;
            next.handle('season_changed', { season: host.dataset.season });
            for (const event of pending.values()) next.handle(event.type, event.detail);
            pending.clear();
            host.dataset.animated = 'true';
        } catch {
            if (controller === session) stop();
        }
    }

    function handle(type, detail = {}) {
        if (reducedMotion.matches || panel.dataset.motionPaused === 'true') return;
        void start();
        if (!controller) return;
        if (!adapter) {
            const key = type.startsWith('rhythm_') || type === 'panel_closed' ? 'rhythm' : type;
            if (type === 'panel_closed') pending.delete('panel_opened');
            pending.set(key, { type, detail });
            return;
        }
        try { adapter.handle(type, detail); } catch { stop(); }
    }

    // A late-loading Rive file must not wave for a tip that has already disappeared.
    panel.addEventListener('invitation_attention_end', () => pending.delete('invitation_attention'));
    for (const type of ['panel_opened', 'panel_closed', 'rhythm_started', 'rhythm_stopped', 'invitation_attention']) {
        panel.addEventListener(type, (event) => {
            if (type === 'panel_opened') {
                host.setAttribute('role', 'button');
                host.setAttribute('tabindex', '0');
                host.setAttribute('aria-label', host.dataset.animateLabel);
            } else if (type === 'panel_closed') {
                for (const attr of ['role', 'tabindex', 'aria-label']) host.removeAttribute(attr);
            }
            handle(type, event.detail);
        });
    }
    host.addEventListener('click', () => handle('pirouette'));
    host.addEventListener('keydown', (event) => {
        if (host.getAttribute('role') !== 'button' || !['Enter', ' '].includes(event.key)) return;
        event.preventDefault();
        handle('pirouette');
    });

    async function refreshAppearance() {
        clearTimeout(refreshTimer);
        if (suspended || document.hidden || !panel.dataset.appearance || appearanceRequest) return;
        const request = new AbortController();
        appearanceRequest = request;
        const timeout = setTimeout(() => request.abort(), 10000);
        let delay = 300000;
        try {
            const response = await fetch(panel.dataset.appearance, { method: 'POST', signal: request.signal, cache: 'no-store', credentials: 'same-origin' });
            if (!response.ok) throw new Error('Appearance unavailable');
            const data = await response.json();
            if (request.signal.aborted || suspended || !figures.has(data.figure)) return;
            if (data.enabled === false) {
                panel.dispatchEvent(new CustomEvent('assistant_disabled'));
                panel.hidden = true;
                stop(); setSeason('');
                return;
            }
            panel.hidden = false;
            if (Number.isFinite(data.now)) {
                // A delayed/stale response must never move a previously known deadline backwards.
                const server = Math.max(data.now * 1000, expiredThrough, clockAnchor ? serverNow() : 0);
                clockAnchor = { server, wall: Date.now(), monotonic: performance.now() };
            }
            if (host.dataset.figure !== data.figure) {
                stop();
                host.dataset.figure = data.figure;
                still.src = new URL(`./figures/SalsaNor-${data.figure}-A-pose.png?v=0.12.4`, import.meta.url);
                still.width = data.figure === 'Guiro' ? 560 : 1440;
                still.height = data.figure === 'Guiro' ? 940 : 1520;
            }
            for (const size of ['desktop', 'mobile']) {
                const value = data['size_' + size];
                if (Number.isFinite(value) && value >= 50 && value <= 220) panel.style.setProperty('--sa-scale-' + size, value / 100);
            }
            if (Number.isInteger(data.label_gap) && data.label_gap >= -80 && data.label_gap <= 120) panel.style.setProperty('--sa-label-gap', data.label_gap + 'px');
            seasonDeadline = Number.isFinite(data.expires_at) ? data.expires_at * 1000 : null;
            if (!expireSeason()) setSeason(data.season);
            scheduleExpiry();
            if (Number.isFinite(data.expires_at) && Number.isFinite(data.now)) {
                delay = Math.min(delay, Math.max(1000, (data.expires_at - data.now) * 1000));
            }
            void start();
        } catch { expireSeason(); /* Keep the figure, but never a known expired accessory. */ }
        finally {
            clearTimeout(timeout);
            if (appearanceRequest === request) appearanceRequest = undefined;
            if (!suspended && !document.hidden) refreshTimer = setTimeout(refreshAppearance, delay);
        }
    }
    reducedMotion.addEventListener('change', () => { if (reducedMotion.matches) stop(); else void start(); });
    panel.addEventListener('assistant_preferences_changed', () => {if(panel.dataset.motionPaused === 'true')stop();else void start();});
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) { stop(); clearTimeout(refreshTimer); appearanceRequest?.abort(); }
        else { scheduleExpiry(); void start(); void refreshAppearance(); }
    });
    window.addEventListener('pagehide', () => {
        suspended = true;
        stop();
        clearTimeout(refreshTimer);
        clearTimeout(expiryTimer);
        appearanceRequest?.abort();
    });
    window.addEventListener('pageshow', () => {
        suspended = false;
        scheduleExpiry();
        void start();
        void refreshAppearance();
    });
    scheduleExpiry();
    void start();
    void refreshAppearance();
}
