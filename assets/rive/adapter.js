const figures = new Set(['Guiro', 'Sving', 'Conga', 'Campana', 'Piano', 'Kontrabass', 'Timbales', 'Bongos', 'Maracas', 'Mikrofon']);
import { seasons as seasonCatalog } from '../season-catalog.js?v=0.12.4';
const seasons = Object.fromEntries(Object.entries(seasonCatalog).map(([key, value]) => [key, value.property]));
const abortError = () => new DOMException('Aborted', 'AbortError');

export async function mount(host, { signal }) {
    if (signal.aborted) throw abortError();
    const { Rive, Layout, Fit, Alignment, RuntimeLoader } = await import('./runtime.js?v=2.55.1');
    if (signal.aborted) throw abortError();
    RuntimeLoader.setWasmUrl(new URL('./rive.wasm', import.meta.url).href);
    RuntimeLoader.setWasmFallbackUrl(new URL('./rive_fallback.wasm', import.meta.url).href);
    const response = await fetch(new URL('./SalsaNor-Assistants.riv?v=1.18', import.meta.url), { signal });
    if (!response.ok) throw new Error(`Rive file: ${response.status}`);
    const buffer = await response.arrayBuffer();
    if (signal.aborted) throw abortError();
    const canvas = document.createElement('canvas');
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.visibility = 'hidden';
    host.append(canvas);
    let rive, vm, observer, frame, timeout, disposed = false;
    let targetX = 0, targetY = 0, lookX = 0, lookY = 0, previousTime;
    let rejectReady;
    const figure = figures.has(host.dataset.figure) ? host.dataset.figure : 'Guiro';
    const events = new AbortController();
    function destroy() {
        if (disposed) return;
        disposed = true;
        clearTimeout(timeout);
        cancelAnimationFrame(frame);
        events.abort();
        signal.removeEventListener('abort', onAbort);
        observer?.disconnect();
        const playing = vm?.boolean('playing');
        if (playing) playing.value = false;
        rive?.cleanup();
        canvas.remove();
    }
    function onAbort() { rejectReady?.(abortError()); destroy(); }
    signal.addEventListener('abort', onAbort, { once: true });
    function setSeason(season) {
        for (const [key, property] of Object.entries(seasons)) vm.number(property).value = key === season ? 100 : 0;
    }
    function tick(time) {
        if (disposed || document.hidden) return;
        const dt = Math.min((time - (previousTime ?? time)) / 1000, .05);
        previousTime = time;
        const mix = 1 - Math.exp(-12 * dt);
        lookX += (targetX - lookX) * mix;
        lookY += (targetY - lookY) * mix;
        vm.number('lookX').value = lookX;
        vm.number('lookY').value = lookY;
        frame = requestAnimationFrame(tick);
    }
    try {
        await new Promise((resolve, reject) => {
            rejectReady = reject;
            timeout = setTimeout(() => reject(new Error('Rive load timeout')), 15000);
            rive = new Rive({
                buffer, canvas, artboard: figure, stateMachine: 'Assistant', autoplay: true, autoBind: true,
                layout: new Layout({ fit: Fit.Contain, alignment: Alignment.Center }),
                enableRiveAssetCDN: false, shouldDisableRiveListeners: true,
                onLoadError: () => reject(new Error('Rive load failed')),
                onLoad: () => {
                    try {
                        if (signal.aborted) throw abortError();
                        vm = rive.viewModelInstance;
                        if (!vm?.trigger('spin') || !vm?.trigger('wave') || !vm?.boolean('playing') || !vm?.number('lookX') || !vm?.number('lookY')
                            || Object.values(seasons).some((name) => !vm.number(name))) throw new Error('Rive contract mismatch');
                        vm.boolean('playing').value = false;
                        setSeason(host.dataset.season);
                        rive.resizeDrawingSurfaceToCanvas(Math.min(devicePixelRatio || 1, 2));
                        observer = new ResizeObserver(() => rive.resizeDrawingSurfaceToCanvas(Math.min(devicePixelRatio || 1, 2)));
                        observer.observe(host);
                        frame = requestAnimationFrame(() => {
                            if (signal.aborted) return reject(abortError());
                            canvas.style.visibility = '';
                            clearTimeout(timeout);
                            resolve();
                            frame = requestAnimationFrame(tick);
                        });
                    } catch (error) { reject(error); }
                },
            });
        });
        rejectReady = undefined;
        window.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'touch') return;
            const rect = host.getBoundingClientRect();
            targetX = Math.max(-4, Math.min(4, (event.clientX - rect.left - rect.width / 2) / Math.max(40, innerWidth / 8)));
            targetY = Math.max(-2, Math.min(2, (event.clientY - rect.top - rect.height / 3) / Math.max(40, innerHeight / 6)));
        }, { passive: true, signal: events.signal });
        document.documentElement.addEventListener('pointerleave', () => { targetX = targetY = 0; }, { signal: events.signal });
        document.addEventListener('visibilitychange', () => {
            cancelAnimationFrame(frame);
            if (document.hidden) rive.stopRendering();
            else { previousTime = undefined; rive.startRendering(); frame = requestAnimationFrame(tick); }
        }, { signal: events.signal });
        return {
            handle(type, detail = {}) {
                if (disposed) return;
                if (type === 'panel_opened' || type === 'invitation_attention') vm.trigger('wave').trigger();
                if (type === 'pirouette') vm.trigger('spin').trigger();
                if (type === 'rhythm_started') vm.boolean('playing').value = true;
                if (type === 'rhythm_stopped' || type === 'panel_closed') vm.boolean('playing').value = false;
                if (type === 'season_changed') setSeason(detail.season);
            },
            destroy,
        };
    } catch (error) { destroy(); throw error; }
}
