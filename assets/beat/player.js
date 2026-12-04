/* A sandboxed document holds exactly one instance of the existing SalsaNor Beat widget. */
(async () => {
    const BASE = 'https://beat.salsanor.no';
    const status = document.querySelector('#status'), host = document.querySelector('#widget');
    const contexts = new Set(); let stopped = false, ready = false, audioReady = false, descriptorReady = false, lastState;
    const send = state => { if (state !== lastState) { lastState = state; parent.postMessage({ type: 'salsanor-beat', state }, '*'); } };
    async function stop() {
        stopped = true;
        send('stopped');
        await Promise.allSettled([...contexts].map(context => context.close()));
        // Acknowledge only after every audio context has actually closed.
        parent.postMessage({ type: 'salsanor-beat', state: 'disposed' }, '*');
    }
    window.addEventListener('pagehide', stop); window.addEventListener('unload', stop);
    window.addEventListener('message', event => { if (event.source === parent && event.data?.type === 'salsanor-beat-stop') stop(); });
    const NativeAudio = window.AudioContext || window.webkitAudioContext;
    if (NativeAudio) window.AudioContext = new Proxy(NativeAudio, { construct(Target, args) { const context = new Target(...args); contexts.add(context); return context; } });
    let config;
    try { config = JSON.parse(decodeURIComponent(location.hash.slice(1))); } catch { config = {}; }
    const english = config.lang === 'en', spanish = config.lang === 'es'; document.documentElement.lang = spanish ? 'es' : english ? 'en' : 'nb';
    status.textContent = spanish ? 'Cargando reproductor …' : english ? 'Loading player …' : 'Laster spiller …';
    const errorText = spanish ? 'No se pudo cargar el reproductor. Usa el enlace a SalsaNor Beat de abajo.' : english ? 'The player could not load. Use the SalsaNor Beat link below.' : 'Spilleren kunne ikke lastes. Bruk lenken til SalsaNor Beat nedenfor.';
    function failed() { stop(); status.textContent = errorText; host.hidden = true; send('error'); }
    try {
        if (!['salsa','merengue'].includes(config.machine) || !/^[a-z][a-z0-9_-]{0,40}$/.test(config.instrument) || typeof config.title !== 'string' || !Number.isInteger(config.bpm) || config.bpm < 60 || config.bpm > 200) throw new Error('Invalid selection');
        const xmlUrl = BASE + '/assets/machines/' + config.machine + '.xml';
        const originalFetch = window.fetch.bind(window);
        const response = await originalFetch(xmlUrl, { credentials: 'omit', cache: 'no-cache' });
        if (!response.ok) throw new Error('Machine unavailable');
        const xml = await response.text();
        if (xml.length > 1048576 || /<!\s*(DOCTYPE|ENTITY)/i.test(xml)) throw new Error('Invalid machine');
        const doc = new DOMParser().parseFromString(xml, 'text/xml');
        if (doc.querySelector('parsererror')) throw new Error('Invalid XML');
        const instruments = [...doc.getElementsByTagNameNS('*', 'instrumentList')[0]?.children || []];
        const instrument = instruments.find(node => node.localName.toLowerCase() === config.instrument);
        const list = [...instrument?.children || []].find(node => node.localName === 'programs');
        const programs = [...list?.children || []].filter(node => node.localName === 'Program');
        const matches = programs.map((node,index) => ({ title: node.getAttribute('title'), index })).filter(row => row.title === config.title);
        if (matches.length !== 1) throw new Error('Program changed');
        // Freeze the validated XML for this instance, so title and program index cannot drift apart.
        window.fetch = async (input, options) => {
            const url = typeof input === 'string' ? input : input.url;
            if (url === xmlUrl) return new Response(xml, { headers: { 'Content-Type':'application/xml' } });
            try {
                const res = await originalFetch(input, { ...options, credentials: 'omit' });
                if (!res.ok) throw new Error('Widget resource unavailable');
                if (/\/assets\/audio\/main\.(mp3|webm)$/.test(url)) audioReady = true;
                if (/\/assets\/audio\/main\.json$/.test(url)) descriptorReady = true;
                return res;
            } catch (error) { failed(); throw error; }
        };
        window.BEAT_MACHINE_BASE_URL = BASE;
        await new Promise((resolve,reject) => { const script = document.createElement('script');script.src = BASE + '/widget.js';script.onload = resolve;script.onerror = reject;document.head.append(script); });
        if (stopped) return;
        // No data-beat-widget attribute: the script's auto-scan stays empty; create() is called once.
        await window.BeatMachineWidget.create(host, { machine: config.machine, instruments: [config.instrument], programs: { [config.instrument]: matches[0].index }, bpm: config.bpm, autoplay: false });
        const observer = new MutationObserver(() => {
            const button = host.querySelector('.playButton');
            if (!button || button.disabled || stopped) return;
            if (!audioReady || !descriptorReady) { failed(); return; }
            const playing = button.classList.contains('playing');
            if (!ready) { ready = true; status.textContent = ''; send('ready'); }
            button.setAttribute('aria-label', spanish ? (playing ? 'Parar' : 'Reproducir') : english ? (playing ? 'Stop' : 'Play') : (playing ? 'Stopp' : 'Spill'));
            send(playing ? 'playing' : 'stopped');
        });
        observer.observe(host,{childList:true,subtree:true,attributes:true,attributeFilter:['class','disabled']});
        window.addEventListener('keydown', event => { if (event.key === 'Escape') parent.postMessage({type:'salsanor-beat',state:'escape'},'*'); });
        setTimeout(() => { if (!ready && !stopped) failed(); }, 20000);
    } catch { failed(); }
})();
