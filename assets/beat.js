import { beginLoading } from './loading.js?v=0.12.4';
export function connectBeat(panel, { strings, emit, close }) {
    const form = panel.querySelector('[data-beat-form]');
    if (!form) return { cancel() {}, show() {} };
    const status = panel.querySelector('[data-beat-status]'), player = panel.querySelector('[data-beat-player]');
    const machine = form.elements.machine, instrument = form.elements.instrument, program = form.elements.program;
    let catalog, request, frame, mounted, playerDone, playerTimeout;
    const norm = text => text.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu,'');
    const currentMachine = () => catalog?.machines.find(item => item.id === machine.value);
    const currentInstrument = () => currentMachine()?.instruments.find(item => item.id === instrument.value);
    const currentProgram = () => currentInstrument()?.programs.find(item => item.key === program.value);
    function stop() {
        playerDone?.(); playerDone = undefined; clearTimeout(playerTimeout);
        if (frame) {
            const retiring = frame;
            frame = undefined; mounted = undefined;
            retiring.hidden = true;
            const remove = () => { clearTimeout(timeout); window.removeEventListener('message', disposed); retiring.remove(); };
            const disposed = event => {
                if (event.source === retiring.contentWindow && event.data?.type === 'salsanor-beat' && event.data.state === 'disposed') remove();
            };
            const timeout = setTimeout(remove, 500);
            window.addEventListener('message', disposed);
            retiring.contentWindow?.postMessage({ type:'salsanor-beat-stop' }, '*');
            emit('rhythm_stopped');
        }
    }
    function cancel() { request?.abort(); request = undefined; stop(); }
    function fill(select, rows, key = 'id') { select.replaceChildren(...rows.map(row => new Option(row.title, row[key]))); }
    function programs() { fill(program, currentInstrument()?.programs || [], 'key'); }
    function instruments() { fill(instrument, currentMachine()?.instruments || []); programs(); }
    function selectPhrase(phrase = '') {
        const q = norm(phrase).replace(/campana/g,'cowbell').replace(/gurio/g,'guiro');
        const words = q.split(/\W+/).filter(word => word.length > 2);
        let best, score = 0;
        for (const m of catalog.machines) for (const i of m.instruments) for (const p of i.programs) {
            const candidate = words.reduce((sum,word) => sum + (norm(p.title).includes(word) ? 3 : norm(i.id+' '+i.title).includes(word) ? 1 : 0),0);
            if (candidate > score) { score = candidate; best = {m,i,p}; }
        }
        if (best) { machine.value=best.m.id;instruments();instrument.value=best.i.id;programs();program.value=best.p.key; }
        const tempo = q.match(/\b(\d{2,3})\s*(?:bpm|slag|beats)/); if (tempo) form.elements.bpm.value = Math.max(60,Math.min(200,Number(tempo[1])));
    }
    async function show(view, options = {}) {
        if (view !== 'rhythm') return;
        cancel(); form.hidden=true;
        const controller=request=new AbortController();
        const done = beginLoading(status, strings.loading, controller.signal, form);
        try {
            const response=await fetch(panel.dataset.rhythmsUrl,{method:'POST',signal:controller.signal,cache:'no-store',credentials:'same-origin'});
            if(!response.ok)throw new Error('Catalog unavailable');
            const data=await response.json();if(controller.signal.aborted)return;
            catalog=data;fill(machine,data.machines);instruments();
            if(options.selection) {
                const selected=options.selection;
                machine.value=selected.machine;instruments();instrument.value=selected.instrument;programs();program.value=selected.program;
                if(!currentProgram())throw Error('Linked rhythm unavailable');
            } else selectPhrase(options.query);
            form.hidden=false;
            status.textContent=data.stale?strings.beatStale:strings.beatHint;
        } catch {if(!controller.signal.aborted)status.textContent=strings.beatError;} finally {done();}
    }
    machine.addEventListener('change',()=>{stop();instruments();status.textContent=strings.beatHint;});
    instrument.addEventListener('change',()=>{stop();programs();status.textContent=strings.beatHint;});
    program.addEventListener('change',()=>{stop();status.textContent=strings.beatHint;});
    form.elements.bpm.addEventListener('change',()=>{stop();status.textContent=strings.beatHint;});
    form.addEventListener('submit',event=>{
        event.preventDefault();stop();const p=currentProgram(),i=currentInstrument(),m=currentMachine();if(!p||!i||!m)return;
        const bpm=Number(form.elements.bpm.value);if(!Number.isInteger(bpm)||bpm<60||bpm>200)return;
        frame=document.createElement('iframe');frame.title=`SalsaNor Beat · ${p.title}`;
        frame.setAttribute('sandbox','allow-scripts allow-popups');frame.setAttribute('allow','autoplay');frame.referrerPolicy='no-referrer';
        const url=new URL('./beat/player.html?v=0.12.4',import.meta.url);
        mounted={instrument:i.id,program:p.title,bpm};
        url.hash=encodeURIComponent(JSON.stringify({machine:m.id,instrument:i.id,title:p.title,bpm,lang:panel.lang}));
        frame.src=url; playerDone=beginLoading(status, strings.loading, undefined, player); player.append(frame);
        playerTimeout=setTimeout(()=>{stop();status.textContent=strings.beatError;},30000);
    });
    window.addEventListener('message',event=>{
        if(!frame||event.source!==frame.contentWindow||event.data?.type!=='salsanor-beat')return;
        switch(event.data.state){
            case 'ready':playerDone?.();playerDone=undefined;clearTimeout(playerTimeout);status.textContent=strings.beatPlay;break;
            case 'playing':emit('rhythm_started',mounted);break;
            case 'stopped':emit('rhythm_stopped');break;
            case 'error':status.textContent=strings.beatError;stop();break;
            case 'escape':close();break;
        }
    });
    panel.addEventListener('orchestra_opened',stop);
    document.addEventListener('visibilitychange',()=>{if(document.hidden){stop();if(panel.dataset.active==='rhythm')status.textContent=strings.beatHint;}});
    window.addEventListener('pagehide',cancel);
    return {cancel,show};
}
