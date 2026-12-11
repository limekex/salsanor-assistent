import { seasons } from '../season-catalog.js?v=0.12.1';
import { createScene } from './scene.js?v=0.12.1';

const words = {
    nb: { play: 'Spill sammen', stop: 'Stopp', volume: 'Lydnivå', pause: 'Pause bevegelser', resume: 'Fortsett bevegelser', loading: 'Gjør orkesteret klart …', ready: 'Velg instrumenter på scenen, og trykk Spill sammen.', playing: 'Orkesteret spiller.', stopped: 'Orkesteret har tatt en pause.', muted: 'Alle instrumentene er dempet.', error: 'Orkesteret kunne ikke startes. Lukk og prøv igjen.', still: 'Figurene vises som stillbilder.', scene: 'Instrumenter i orkesteret', on: 'med', off: 'dempet' },
    en: { play: 'Play together', stop: 'Stop', volume: 'Volume', pause: 'Pause motion', resume: 'Resume motion', loading: 'Getting the orchestra ready …', ready: 'Choose instruments on the stage, then press Play together.', playing: 'The orchestra is playing.', stopped: 'The orchestra is taking a break.', muted: 'All instruments are muted.', error: 'The orchestra could not start. Close and try again.', still: 'The figures are shown as still images.', scene: 'Orchestra instruments', on: 'on', off: 'muted' },
    es: { play: 'Tocar juntos', stop: 'Parar', volume: 'Volumen', pause: 'Pausar movimiento', resume: 'Reanudar movimiento', loading: 'Preparando la orquesta…', ready: 'Elige instrumentos en el escenario y pulsa Tocar juntos.', playing: 'La orquesta está tocando.', stopped: 'La orquesta está descansando.', muted: 'Todos los instrumentos están silenciados.', error: 'No se pudo iniciar la orquesta. Cierra y vuelve a intentarlo.', still: 'Las figuras se muestran como imágenes fijas.', scene: 'Instrumentos de la orquesta', on: 'activo', off: 'silenciado' },
};
const mod = (x, n) => (x % n + n) % n;
const ease = x => { x = Math.max(0, Math.min(1, x)); return x * x * (3 - 2 * x); };
const el = (tag, className, text) => { const n = document.createElement(tag); if (className) n.className = className; if (text) n.textContent = text; return n; };
const icon = path => `<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${path}</svg>`;
const instructions = {
    nb: { title: 'Slik spiller orkestret', button: 'Om orkestret', close: 'Lukk forklaringen', mix: 'Trykk spill, og klikk på figurene for å ta instrumenter inn og ut. Mikrofonens telling starter dempet.', controls: 'Bevegelsespause lar lyden fortsette. Juster lydnivået med skyveknappen. Bruk Tab, Enter eller mellomrom på tastaturet.' },
    en: { title: 'How the orchestra works', button: 'About the orchestra', close: 'Close instructions', mix: 'Press play, then click the musicians to bring instruments in and out. The microphone’s counting voice starts muted.', controls: 'Pause motion keeps the sound playing. Adjust the volume with the slider. Use Tab, Enter or Space on your keyboard.' },
    es: { title: 'Cómo funciona la orquesta', button: 'Acerca de la orquesta', close: 'Cerrar instrucciones', mix: 'Pulsa reproducir y haz clic en los músicos para activar o silenciar instrumentos. La cuenta del micrófono comienza silenciada.', controls: 'Pausar el movimiento mantiene el sonido. Ajusta el volumen con el control deslizante. Usa Tab, Intro o la barra espaciadora.' },
};
let playerId = 0;

/** One disposable concert. Audio sources run continuously through mute and layout changes. */
export function createPlayer(host, { language = 'nb', season = '', assetUrl = new URL('../rive/SalsaNor-Assistants.riv?v=1.18', import.meta.url), manifestUrl = new URL('./ensemble.json?v=1.18', import.meta.url), layoutUrl = new URL('./stage/layout.json?v=1.18', import.meta.url) } = {}) {
    const t = words[language] || words.nb, abort = new AbortController(), { signal } = abort;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const rigs = new Map(), buffers = new Map(), active = new Map(), releases = new Map();
    let disposed = false, generation = 0, frame, context, master, manifest, layouts, scene, board = '', startTime = null, currentSeason = season, frozen = null, motionPaused = reduced.matches, pending = false, lastDraw = 0;
    const born = performance.now() / 1000;
    let reviewGroove = true;
    let pointer = null;
    const help = instructions[language] || instructions.nb;
    let id = ++playerId;
    while (document.getElementById('sa-orchestra-info-' + id)) id = ++playerId;
    const controls = el('div', 'sa-orchestra-controls'), leftControls = el('div', 'sa-orchestra-control-group');
    const motionButton = el('button', 'sa-orchestra-motion'), infoButton = el('button', 'sa-orchestra-info');
    motionButton.type = infoButton.type = 'button'; motionButton.disabled = true;
    motionButton.innerHTML = icon('<path d="M9 5v9m6-9v9M3 19q3-4 6 0t6 0t6 0"/>');
    infoButton.innerHTML = icon('<circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10v.01"/>');
    infoButton.setAttribute('aria-label', help.button); infoButton.title = help.button; infoButton.setAttribute('aria-expanded', 'false'); infoButton.setAttribute('aria-controls', 'sa-orchestra-info-' + id);
    const volumeLabel = el('label', 'sa-orchestra-volume'), volume = el('input'); volume.type = 'range'; volume.min = 0; volume.max = .34; volume.step = .01; volume.value = .3;
    volumeLabel.innerHTML = icon('<path d="M11 4 5 9H2v6h3l6 5V4zm4 4a6 6 0 0 1 0 8m3-11a10 10 0 0 1 0 14"/>'); volumeLabel.title = t.volume; volumeLabel.append(el('span', 'sa-orchestra-sr', t.volume), volume);
    const stage = el('div', 'sa-orchestra-stage'), canvas = el('canvas'), scenery = el('img', 'sa-orchestra-scenery'), fallback = el('div', 'sa-orchestra-fallbacks');
    canvas.setAttribute('aria-hidden', 'true'); scenery.alt = ''; fallback.setAttribute('aria-hidden', 'true');
    const members = el('div', 'sa-orchestra-members'); members.setAttribute('role', 'group'); members.setAttribute('aria-label', t.scene);
    const transport = el('button', 'sa-orchestra-transport sa-orchestra-play'); transport.type = 'button'; transport.disabled = true;
    leftControls.append(motionButton, infoButton); controls.append(leftControls, transport, volumeLabel);
    const artwork = el('div', 'sa-orchestra-artwork'); artwork.append(scenery, fallback, canvas, members);
    const info = el('section', 'sa-orchestra-info-panel'); info.id = 'sa-orchestra-info-' + id; info.hidden = true; info.setAttribute('aria-labelledby', 'sa-orchestra-info-title-' + id);
    const infoTitle = el('h3', '', help.title); infoTitle.id = 'sa-orchestra-info-title-' + id; infoTitle.tabIndex = -1;
    const infoClose = el('button', 'sa-orchestra-info-close', '×'); infoClose.type = 'button'; infoClose.setAttribute('aria-label', help.close);
    info.append(infoTitle, el('p', '', help.mix), el('p', '', help.controls), infoClose);
    const status = el('p', 'sa-orchestra-status is-visible is-loading', t.loading); status.setAttribute('role', 'status'); status.setAttribute('aria-live', 'polite');
    stage.append(artwork, info, controls, status);
    const viewport = el('div', 'sa-orchestra-viewport'); viewport.append(stage);
    host.replaceChildren(viewport);
    function announce(message, visible = false) { status.classList.toggle('is-loading', message === t.loading); status.classList.toggle('is-visible', visible || message === t.loading); status.textContent = message; }
    function showInfo(show, focus = false) {
        info.hidden = !show; infoButton.setAttribute('aria-expanded', String(show));
        if (show) infoTitle.focus({ preventScroll: true });
        if (focus) infoButton.focus({ preventScroll: true });
    }
    infoButton.onclick = () => showInfo(info.hidden);
    infoClose.onclick = () => showInfo(false, true);
    document.addEventListener('click', event => { if (!info.hidden && !info.contains(event.target) && !infoButton.contains(event.target)) showInfo(false); }, { signal });
    host.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !info.hidden) { event.preventDefault(); event.stopPropagation(); showInfo(false, true); }
    }, { signal });
    window.addEventListener('pointermove', event => {
        pointer = event.pointerType === 'touch' ? null : { x: event.clientX, y: event.clientY };
    }, { passive: true, signal });
    window.addEventListener('pointerdown', event => { if (event.pointerType === 'touch') pointer = null; }, { passive: true, signal });
    document.documentElement.addEventListener('pointerleave', () => { pointer = null; }, { signal });
    window.addEventListener('blur', () => { pointer = null; }, { signal });
    function updateFaces(now) {
        const dt = Math.min(.05, lastDraw ? now - lastDraw : 1 / 60), blend = 1 - Math.exp(-10 * dt);
        const area = artwork.getBoundingClientRect(), plan = layouts[board];
        let concern = 0;
        if (pointer && startTime !== null && info.hidden) {
            const button = transport.getBoundingClientRect();
            const distance = Math.max(0, Math.hypot(pointer.x - button.left - button.width / 2, pointer.y - button.top - button.height / 2) - button.width / 2);
            concern = ease(1 - distance / 130);
        }
        for (const [id, rig] of rigs) {
            let x = 0, y = 0;
            if (pointer && area.width && area.height) {
                const { rect } = plan.members[id];
                const headX = area.left + (rect.x + rect.width / 2) / plan.width * area.width;
                const headY = area.top + (rect.y + rect.height * .25) / plan.height * area.height;
                x = (pointer.x - headX) / Math.max(60, area.width * .23);
                y = (pointer.y - headY) / Math.max(50, area.height * .18);
                const length = Math.max(1, Math.hypot(x, y));
                x = 4 * x / length; y = 2 * y / length;
            }
            rig.lookX += (x - rig.lookX) * blend; rig.lookY += (y - rig.lookY) * blend;
            rig.concern += (concern - rig.concern) * blend;
        }
    }
    function heardTime() {
        if (!context) return 0;
        const stamp = context.getOutputTimestamp?.();
        if (stamp?.performanceTime > 0 && stamp.contextTime > 0) {
            const time = stamp.contextTime + (performance.now() - stamp.performanceTime) / 1000;
            if (Math.abs(context.currentTime - time) < .5) return Math.min(context.currentTime, time);
        }
        return Math.max(0, context.currentTime - (context.outputLatency || context.baseLatency || 0));
    }
    function paintTransport() {
        const playing = startTime !== null;
        transport.disabled = !manifest;
        transport.setAttribute('aria-label', playing || pending ? t.stop : t.play);
        transport.title = playing || pending ? t.stop : t.play;
        transport.setAttribute('aria-pressed', String(playing));
        transport.classList.toggle('sa-orchestra-play', !playing && !pending); transport.classList.toggle('sa-orchestra-stop', playing || pending);
        transport.innerHTML = playing || pending ? icon('<path fill="currentColor" stroke="none" d="M5 5h14v14H5z"/>') : icon('<path fill="currentColor" stroke="none" d="m6 3 15 9-15 9z"/>');
        motionButton.setAttribute('aria-label', motionPaused ? t.resume : t.pause); motionButton.title = motionPaused ? t.resume : t.pause;
        motionButton.setAttribute('aria-pressed', String(motionPaused));
    }
    function setSeason(next) {
        currentSeason = Object.hasOwn(seasons, next) ? next : '';
        scene?.setSeason(currentSeason);
        for (const rig of rigs.values()) {
            rig.still.src = new URL(currentSeason ? `../figures/seasonal/${rig.member.artboard}-${currentSeason}.webp?v=0.12.1` : `../figures/SalsaNor-${rig.member.artboard}-A-pose.png?v=0.12.1`, import.meta.url);
        }
        lastDraw = 0;
    }
    function resize() {
        if (!layouts || disposed) return;
        const expanded = !!host.closest('.sa-orchestra-shell.is-fullscreen');
        const width = viewport.clientWidth, height = viewport.clientHeight - controls.offsetHeight;
        const next = (expanded ? width / Math.max(1, height) < 1.2 : width < 760) ? 'Orchestra_Portrait' : 'Orchestra_Wide', layout = layouts[next];
        if (expanded) {
            // Fit the complete scene, with a lower size limit for usable touch targets.
            const minimum = Math.min(width, next === 'Orchestra_Wide' ? 320 : 280);
            stage.style.width = `${Math.min(width, Math.max(minimum, height * layout.width / layout.height))}px`;
        } else stage.style.removeProperty('width');
        if (next !== board) {
            board = next; stage.dataset.layout = board; artwork.style.aspectRatio = `${layout.width}/${layout.height}`;
            scenery.src = new URL(`./stage/${board}.svg?v=1.18`, import.meta.url);
            for (const [id, rig] of rigs) {
                const { rect, transform: p, size } = layout.members[id];
                Object.assign(rig.button.style, { left: `${(rect.x + rect.width / 2) / layout.width * 100}%`, top: `${(rect.y + rect.height / 2) / layout.height * 100}%`, width: `${rect.width / layout.width * 100}%`, height: `${rect.height / layout.height * 100}%` });
                Object.assign(rig.still.style, { left: `${p.x / layout.width * 100}%`, top: `${p.y / layout.height * 100}%`, width: `${size[0] * p.scaleX / layout.width * 100}%`, height: `${size[1] * p.scaleY / layout.height * 100}%`, transform: `rotate(${p.rotation}deg)` });
            }
        }
        stage.style.setProperty('--sa-controls-height', controls.offsetHeight + 'px');
        const dpr = Math.min(devicePixelRatio || 1, 2), w = Math.max(1, Math.round(stage.clientWidth * dpr)), h = Math.max(1, Math.round(w * layout.height / layout.width));
        if (canvas.width !== w || canvas.height !== h) { canvas.width = w; canvas.height = h; }
        lastDraw = 0;
    }
    const observer = new ResizeObserver(resize); observer.observe(viewport); observer.observe(controls);
    function stop(hard = false) {
        generation++; pending = false;
        const heard = heardTime();
        for (const [id, sound] of active) {
            if (!hard && !rigs.get(id).muted) releases.set(id, { at: performance.now() / 1000, phase: mod(heard - sound.start, manifest.durationSeconds) });
            sound.gain.gain.cancelScheduledValues(context.currentTime);
            if (!hard) sound.gain.gain.setTargetAtTime(0, context.currentTime, .008);
            sound.node.stop(hard ? context.currentTime : context.currentTime + .05);
        }
        active.clear(); startTime = null;
        if (hard) {
            releases.clear();
            for (const rig of rigs.values()) { rig.grooveMix = 0; rig.grooveTarget = 0; rig.grooveBlend = null; }
        }
        if (!disposed) { paintTransport(); announce(t.stopped); }
        lastDraw = 0;
    }
    async function play() {
        if (disposed || !manifest || pending || startTime !== null) return;
        stop(true); frozen = null; pending = true;
        const request = generation;
        try {
            // Create/resume in the user gesture before awaiting network or decoding.
            if (!context) {
                context = new AudioContext({ latencyHint: 'interactive' }); master = context.createGain(); master.gain.value = Number(volume.value); master.connect(context.destination);
                context.addEventListener('statechange', () => { if (!disposed && startTime !== null && context.state !== 'running') stop(true); }, { signal });
            }
            const resumed = context.resume(); paintTransport(); announce(t.loading);
            await resumed;
            await Promise.all(manifest.members.map(async member => {
                if (buffers.has(member.id)) return;
                const response = await fetch(new URL(member.wav, manifestUrl), { signal });
                if (!response.ok) throw Error('Audio unavailable');
                const buffer = await context.decodeAudioData(await response.arrayBuffer());
                if (disposed || request !== generation) return;
                if (Math.abs(buffer.duration - manifest.durationSeconds) > .005) throw Error('Audio duration does not match animation');
                buffers.set(member.id, buffer);
            }));
            if (disposed || request !== generation || document.hidden) return;
            startTime = context.currentTime + .15;
            for (const member of manifest.members) {
                const node = context.createBufferSource(), gain = context.createGain();
                node.buffer = buffers.get(member.id); node.loop = true; node.loopStart = 0; node.loopEnd = manifest.durationSeconds;
                gain.gain.value = rigs.get(member.id).muted ? 0 : 1; node.connect(gain); gain.connect(master);
                node.onended = () => { node.disconnect(); gain.disconnect(); };
                node.start(startTime); active.set(member.id, { node, gain, start: startTime });
            }
            pending = false; paintTransport(); announce([...rigs.values()].every(r => r.muted) ? t.muted : t.playing);
        } catch (error) {
            if (disposed || request !== generation) return;
            stop(true); announce(t.error, true);
        }
    }
    function mute(id, value) {
        const rig = rigs.get(id); if (!rig || disposed) return;
        rig.muted = !!value; rig.button.setAttribute('aria-pressed', String(!rig.muted));
        rig.button.dataset.muted = String(rig.muted); rig.still.classList.toggle('is-muted', rig.muted);
        const sound = active.get(id);
        if (sound) {
            sound.gain.gain.setTargetAtTime(value ? 0 : 1, context.currentTime, .015);
            if (value) releases.set(id, { at: performance.now() / 1000, phase: mod(heardTime() - sound.start, manifest.durationSeconds) });
            else releases.delete(id);
        }
        announce([...rigs.values()].every(r => r.muted) ? t.muted : `${rig.member.name}: ${value ? t.off : t.on}.`);
        lastDraw = 0;
    }
    function tick() {
        if (disposed) return;
        const now = performance.now() / 1000, heard = heardTime();
        if (!document.hidden && (!motionPaused || !lastDraw || frozen !== null)) {
            if (!motionPaused && frozen === null) updateFaces(now);
            for (const [id, rig] of rigs) {
                const sound = active.get(id), release = releases.get(id); let phase = 0, mix = 0;
                if (frozen !== null) { phase = frozen; mix = 1; }
                else if (sound && !rig.muted) { phase = Math.max(0, heard - sound.start); mix = 1; }
                else if (release) { phase = release.phase; mix = 1 - ease((now - release.at) / .22); if (mix <= 0) releases.delete(id); }
                rig.phase = mod(phase, manifest.durationSeconds); rig.mix = mix;
                // Conducting is visual: Mikrofon keeps time even when its voice is muted.
                const target = frozen !== null ? Number(reviewGroove) : Number(startTime !== null && heard >= startTime && (id === 'Mikrofon' || !rig.muted));
                if (frozen !== null) { rig.grooveMix = target; rig.grooveTarget = target; rig.grooveBlend = null; }
                else if (target !== rig.grooveTarget) {
                    rig.grooveBlend = { at: now, from: rig.grooveMix }; rig.grooveTarget = target;
                }
                if (rig.grooveBlend) {
                    const blend = ease((now - rig.grooveBlend.at) / .22);
                    rig.grooveMix = rig.grooveBlend.from + (target - rig.grooveBlend.from) * blend;
                    if (blend === 1) rig.grooveBlend = null;
                }
                if (frozen !== null) rig.groovePhase = mod(frozen, manifest.durationSeconds);
                else if (startTime !== null) rig.groovePhase = mod(Math.max(0, heard - startTime), manifest.durationSeconds);
            }
            try { scene?.draw(board, layouts[board], rigs, startTime !== null, frozen !== null ? 0 : now - born, !motionPaused, mod(Math.max(0, heard - (startTime ?? heard)), manifest.durationSeconds), startTime !== null && heard >= startTime && Number(volume.value) > 0 && [...rigs.values()].some(r => !r.muted)); }
            catch { scene?.destroy(); scene = null; stage.classList.remove('has-rive'); motionButton.disabled = true; announce(t.still, true); }
            lastDraw = now;
        }
        frame = scene ? scene.runtime.requestAnimationFrame(tick) : requestAnimationFrame(tick);
    }
    transport.onclick = () => startTime !== null || pending ? stop() : play();
    motionButton.onclick = () => { motionPaused = !motionPaused; lastDraw = 0; paintTransport(); };
    function volumeChanged() {
        volume.setAttribute('aria-valuetext', `${Math.round(Number(volume.value) / Number(volume.max) * 100)} %`);
        if (master) master.gain.setTargetAtTime(Number(volume.value), context.currentTime, .015);
    }
    volume.oninput = volumeChanged;
    paintTransport();
    const ready = (async () => {
        const responses = await Promise.all([fetch(manifestUrl, { signal }), fetch(layoutUrl, { signal })]);
        if (responses.some(r => !r.ok)) throw Error('Orchestra unavailable');
        const [data, plan] = await Promise.all(responses.map(r => r.json()));
        if (disposed) return;
        if (data.durationSeconds !== 4 || !data.members?.length || new Set(data.members.map(m => m.id)).size !== data.members.length) throw Error('Invalid orchestra manifest');
        for (const layout of Object.values(plan)) if (data.members.some(m => !layout.members[m.id])) throw Error('Missing scene placement');
        layouts = plan;
        for (const member of data.members) {
            const button = el('button', 'sa-orchestra-member'), label = el('span', 'sa-orchestra-member-label', member.name), still = el('img');
            button.type = 'button'; button.dataset.member = member.id; button.setAttribute('aria-label', `${member.name} · ${member.pattern}`); button.disabled = true; button.append(label);
            still.alt = ''; fallback.append(still); members.append(button);
            const rig = { member, button, still, muted: !!member.defaultMuted, phase: 0, mix: 0, groovePhase: 0, grooveMix: 0, grooveTarget: 0, grooveBlend: null, lookX: 0, lookY: 0, concern: 0 }; rigs.set(member.id, rig);
            button.onclick = () => mute(member.id, !rig.muted);
            mute(member.id, rig.muted);
        }
        resize(); setSeason(currentSeason);
        try {
            const loaded = await createScene(canvas, { members: data.members, assetUrl, signal });
            if (disposed) { loaded.destroy(); return; }
            scene = loaded; scene.setSeason(currentSeason);
            for (const [id, rig] of rigs) rig.animation = scene.rigs.get(id);
            stage.classList.add('has-rive'); motionButton.disabled = false;
        } catch (error) { if (disposed) return; }
        if (disposed) return;
        manifest = data;
        volume.max = Math.min(.34, Number.isFinite(data.maxGain) ? Math.max(0, data.maxGain) : .3); volume.value = Math.min(Number(volume.value), Number(volume.max)); volumeChanged();
        for (const rig of rigs.values()) rig.button.disabled = false;
        paintTransport(); announce(t.ready + (scene ? '' : ' ' + t.still)); tick();
    })().catch(() => { if (!disposed) { manifest = null; announce(t.error, true); } });
    document.addEventListener('visibilitychange', () => { if (document.hidden) { pointer = null; stop(true); } else lastDraw = 0; }, { signal });
    reduced.addEventListener('change', () => { motionPaused = reduced.matches; releases.clear(); lastDraw = 0; paintTransport(); }, { signal });
    function destroy() {
        if (disposed) return;
        stop(true); disposed = true; abort.abort(); observer.disconnect();
        if (scene) scene.runtime.cancelAnimationFrame(frame); else cancelAnimationFrame(frame);
        scene?.destroy(); scene = null; rigs.clear(); buffers.clear(); void context?.close(); host.replaceChildren();
    }
    return { ready, play, stop, mute, setSeason, destroy, resize, get rigs() { return rigs; }, get audioContext() { return context; }, get active() { return [...active.keys()]; }, get startTime() { return startTime; }, get board() { return board; }, get scene() { return scene; }, heardTime,
        review(time, { groove = true } = {}) { stop(true); frozen = time; reviewGroove = groove; lastDraw = 0; }, resumeIdle() { frozen = null; stop(true); } };
}
