const types = new Set(['unknown','home','courses','course','event','faq','article','membership']);
const allowed = ['p','page_id','post_type','avada_faq','tribe_events','eventDate','rnl_course','rnl_period','lang'];
const forbidden = ['preview','preview_id','preview_nonce','rnl_station','rnl_dashboard','rest_route'];
const baseLanguage = code => ({no:'nb',nb:'nb',en:'en',es:'es'})[(code || '').toLowerCase().split(/[-_]/)[0]];
const freeze = value => { if (value && typeof value === 'object') { Object.values(value).forEach(freeze); Object.freeze(value); } return value; };

/** Public, freshly validated context for consumers. Does not change the help menu. */
export function connectPageContext(panel) {
    if (!panel.dataset.contextUrl) return;
    let controller, snapshot, signature = '', validUntil = 0, retryAt = 0, generation = 0, disposed = false;
    const language = () => {
        const base = baseLanguage(panel.lang), site = panel.dataset.siteLang;
        return base ? {base,code:baseLanguage(site) === base ? site : base} : null;
    };
    function route() {
        const lang = language(); if (!lang) return null;
        const url = new URL(location.href);
        if (url.username || url.password || forbidden.some(key => url.searchParams.has(key))) return null;
        for (const key of url.searchParams.keys()) {
            if (!allowed.includes(key) && !/^utm_[a-z_]+$/i.test(key) && !['gclid','fbclid','msclkid','_gl','rnl_day','rnl_level','rnl_view','rnl_combine','rnl_main'].includes(key)) return null;
        }
        const query = new URLSearchParams();
        for (const key of allowed) {
            if (url.searchParams.getAll(key).length > 1 || url.searchParams.has(key+'[]')) return null;
            if (url.searchParams.has(key)) query.set(key, url.searchParams.get(key));
        }
        query.sort(); url.search = query.toString(); url.hash = '';
        return {url:url.href,lang:lang.code,key:url.href+'|'+lang.code};
    }
    const general = () => freeze({schema:1,type:'unknown',language:language()?.base || 'nb',site_language:language()?.code || 'nb',source:'automatic',reference:null,page:null});
    function announce(value) { panel.dispatchEvent(new CustomEvent('assistant_context_changed', {detail:value})); }
    function invalidate() {
        controller?.abort(); controller = undefined; generation++; snapshot = undefined; validUntil = 0;
        announce(general());
    }
    function current() {
        if (!snapshot || disposed || document.hidden || route()?.key !== signature || performance.now() >= validUntil) return general();
        return snapshot;
    }
    async function refresh() {
        invalidate(); const request = route(); signature = request?.key || ''; retryAt = Infinity;
        if (disposed || document.hidden || !request) return general();
        const token = generation, started = performance.now(), pending = controller = new AbortController();
        let deadline;
        try {
            const data = await Promise.race([
                (async () => {
                    const response = await fetch(panel.dataset.contextUrl, {method:'POST',credentials:'same-origin',cache:'no-store',signal:pending.signal,
                        headers:{'Content-Type':'application/json'},body:JSON.stringify({url:request.url,lang:request.lang})});
                    if (!response.ok) throw Error('Context unavailable');
                    return response.json();
                })(),
                new Promise((resolve,reject) => {deadline = setTimeout(() => {pending.abort();reject(Error('Context timeout'));},10000);})
            ]);
            if (disposed || token !== generation || pending.signal.aborted || route()?.key !== request.key) return current();
            if (data.schema !== 1 || !types.has(data.type) || data.language !== baseLanguage(request.lang)
                || baseLanguage(data.site_language) !== data.language || !Number.isFinite(data.now) || !Number.isFinite(data.expires_at)
                || data.expires_at <= data.now || (data.type !== 'unknown' && !data.reference)) throw Error('Invalid context');
            const remaining = Math.min(300000,(data.expires_at-data.now)*1000) - (performance.now()-started);
            if (remaining <= 0) throw Error('Expired context');
            snapshot = freeze(data); validUntil = performance.now() + remaining; retryAt = validUntil;
            announce(snapshot); return snapshot;
        } catch {
            if (token === generation) { snapshot = undefined; retryAt = performance.now()+30000; }
            return general();
        } finally { clearTimeout(deadline); if (token === generation) controller = undefined; }
    }
    const changed = () => { if (!disposed) void refresh(); };
    const pageHidden = () => { invalidate(); retryAt = 0; };
    const visibility = () => document.hidden ? pageHidden() : changed();
    const observer = new MutationObserver(changed); observer.observe(panel,{attributes:true,attributeFilter:['lang','data-site-lang']});
    // URL identity only, never history contents. current() also checks identity synchronously.
    const timer = setInterval(() => {
        if (disposed || document.hidden) return;
        const key = route()?.key || '';
        if (key !== signature || (key && performance.now() >= retryAt)) changed();
    },1000);
    const shown = event => { if(event.persisted) changed(); };
    window.addEventListener('popstate',changed); window.addEventListener('pageshow',shown); window.addEventListener('pagehide',pageHidden);
    document.addEventListener('visibilitychange',visibility); panel.addEventListener('assistant_context_refresh',changed);
    function dispose() {
        if (disposed) return; disposed = true; invalidate(); clearInterval(timer); observer.disconnect();
        window.removeEventListener('popstate',changed); window.removeEventListener('pageshow',shown); window.removeEventListener('pagehide',pageHidden);
        document.removeEventListener('visibilitychange',visibility); panel.removeEventListener('assistant_context_refresh',changed);
        panel.removeEventListener('assistant_disabled',dispose);
    }
    panel.addEventListener('assistant_disabled',dispose);
    const api = Object.freeze({current,refresh,dispose,request:()=>disposed || document.hidden ? null : (()=>{const r=route();return r ? freeze({url:r.url,lang:r.lang}) : null;})()}); panel.salsanorContext = api; void refresh(); return api;
}
