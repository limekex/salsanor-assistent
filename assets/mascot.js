// Set to () => import('./rive/adapter.js') when the local rig adapter is ready.
const loadAnimatedAdapter = null;
const animatedEvents = ['panel_opened', 'answer_shown', 'rhythm_started', 'rhythm_stopped'];

export function connectMascot(panel) {
    const host = panel.querySelector('[data-figure]');
    if (!host) return;

    const still = host.querySelector('img');
    const mute = panel.querySelector('[data-mascot-sound]');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    let controller;
    let adapter;
    let pending = new Map();

    still.addEventListener('error', () => { still.hidden = true; });
    if (still.complete && !still.naturalWidth) still.hidden = true;

    function stop() {
        controller?.abort();
        controller = undefined;
        pending.clear();
        const current = adapter;
        adapter = undefined;
        still.hidden = still.complete && !still.naturalWidth;
        mute.hidden = true;
        mute.setAttribute('aria-pressed', 'false');
        current?.destroy();
    }

    async function open() {
        if (!loadAnimatedAdapter || reducedMotion.matches || controller) return;

        const session = new AbortController();
        controller = session;
        const signal = session.signal;
        try {
            const module = await loadAnimatedAdapter();
            if (signal.aborted) return;
            const next = await module.mount(host, { signal, sound: false });
            if (signal.aborted) {
                next.destroy();
                return;
            }
            adapter = next;
            for (const event of pending.values()) next.handle(event.type, event.detail);
            pending = new Map();
            still.hidden = true;
            mute.hidden = typeof next.setSound !== 'function';
        } catch {
            if (!signal.aborted) stop();
        }
    }

    for (const type of animatedEvents) {
        panel.addEventListener(type, (event) => {
            if (type === 'panel_opened') void open();
            if (!controller) return;
            if (!adapter) {
                const key = type.startsWith('rhythm_') ? 'rhythm' : type;
                if (type === 'rhythm_stopped') pending.delete(key);
                else pending.set(key, event);
                return;
            }
            try { adapter.handle(type, event.detail); } catch { stop(); }
        });
    }
    panel.addEventListener('panel_closed', stop);
    reducedMotion.addEventListener('change', () => { if (reducedMotion.matches) stop(); });
    mute.addEventListener('click', () => {
        if (!adapter?.setSound) return;
        const enabled = mute.getAttribute('aria-pressed') === 'false';
        try {
            adapter.setSound(enabled);
            mute.setAttribute('aria-pressed', String(enabled));
        } catch {
            stop();
        }
    });
}
