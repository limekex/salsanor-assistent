import { beginLoading } from './loading.js?v=0.12.3';

/** Small, opt-in page shortcuts. Context facts never survive a changed route or expiry. */
export function connectContextHelp(panel, { strings, navigate }) {
    const header = panel.querySelector('.sa-header'), body = panel.querySelector('.sa-body');
    const menu = panel.querySelector('[data-page-actions]'), ask = panel.querySelector('[data-ask]');
    if(!header || !body || !menu || !ask || !panel.dataset.contextHelpUrl) return {cancel(){},show(){},url:()=>'',render(result,target){target.textContent=strings.contextError || '';}};
    const node = (tag, text) => { const n = document.createElement(tag); if(text) n.textContent = text; return n; };
    // One shared header field for every page type and dialog view. Upgrade cached
    // pre-0.10.3 markup too, where "About: title" lived inside the scrolling body.
    const scope = panel.querySelector('[data-page-scope]') || node('div');
    const toggle = scope.querySelector('[data-page-toggle]') || node('button');
    const prefix = node('small'), caption = node('strong'), scopeText = node('div');
    prefix.dataset.pagePrefix = ''; caption.dataset.pageCaption = ''; scopeText.append(prefix, caption);
    toggle.type = 'button'; toggle.dataset.pageToggle = '';
    scope.classList.add('sa-page-scope'); scope.dataset.pageScope = ''; scope.hidden = true;
    scope.replaceChildren(scopeText, toggle); header.after(scope);
    const viewing = strings.contextViewing || strings.contextAbout?.replace('%s','').replace(/:\s*$/,'').trim() || strings.contextPage;
    let contextStatus = panel.querySelector('[data-context-status]');
    if(!contextStatus) {contextStatus=node('p');contextStatus.dataset.contextStatus='';contextStatus.setAttribute('role','status');body.prepend(contextStatus);}
    let generalCaption = panel.querySelector('[data-general-caption]');
    if(!generalCaption) {generalCaption=node('p',panel.querySelector('.sa-secondary')?.getAttribute('aria-label'));generalCaption.dataset.generalCaption='';generalCaption.className='sa-general-caption';generalCaption.hidden=true;menu.after(generalCaption);}
    let all = false, signature = '', request, generation = 0, timer, expiry = 0, opened = false, activeResult, disposed = false;
    const route = () => panel.salsanorContext?.request();
    const key = () => { const r = route(); return r ? r.url + '|' + r.lang : ''; };
    function cancel() { generation++; request?.abort(); request = undefined; clearTimeout(timer); }
    function homeContext(active) {
        panel.classList.toggle('sa-has-context', active);
        generalCaption.hidden = !active;
        // A late response must not remove the control someone is already typing in.
        ask.hidden = active && !ask.contains(document.activeElement);
    }
    ask.addEventListener('focusout', () => queueMicrotask(() => homeContext(panel.classList.contains('sa-has-context'))));
    function clear() {
        cancel(); menu.replaceChildren(); menu.hidden = true; expiry = 0; homeContext(false);
        contextStatus.textContent=''; scopeLabel();
        if (activeResult?.isConnected) {
            panel.salsanorInsights?.clearAnswer();
            const focused=activeResult.contains(document.activeElement), message=node('p', strings.contextExpired);
            message.tabIndex=-1; message.setAttribute('role','status');
            activeResult.replaceChildren(message); activeResult=undefined;
            if(focused)message.focus({preventScroll:true});
        }
    }
    function scopeLabel(title = '') {
        scope.hidden = !opened || (!title && !all);
        caption.textContent = all ? strings.contextAll : title;
        prefix.textContent = all ? strings.contextScope || '' : viewing;
        prefix.hidden = !prefix.textContent;
        const label = all ? strings.contextUsePage : strings.contextAll;
        toggle.dataset.saAction = all ? 'context' : 'search';
        toggle.setAttribute('aria-label', label); toggle.title = label;
        toggle.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
            + (all ? '<path d="M14 3H6v18h12V7zM14 3v5h4M13 11l-3 3 3 3M10 14h6"/>' : '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>') + '</svg>';
        // Its name describes the next action; a pressed state would describe the opposite scope.
        toggle.removeAttribute('aria-pressed');
    }
    function action(item) {
        const control = node(item.view ? 'button' : 'a', item.label);
        control.dataset.saAction=item.kind==='registration'?'registration':item.view==='context'?(item.intent==='membership'?'membership':item.intent || 'details'):item.view || 'source';
        // Keep the decorative CSS chevron out of the accessible name.
        control.setAttribute('aria-label', item.label);
        if (item.view) {
            control.type = 'button';
            control.addEventListener('click', () => {
                if(item.view === 'context') void load(item.intent, control);
                else navigate(item.view, item);
            });
        } else control.href = item.url;
        if(item.primary) control.classList.add('sa-context-primary');
        return control;
    }
    function render(result, target) {
        panel.salsanorInsights?.clearAnswer();
        target.replaceChildren(); activeResult = target;
        if(Number.isFinite(result.expires_at) && result.expires_at<=result.now){target.append(node('p',strings.contextExpired));return;}
        const contextual = result.context && result.context.type !== 'unknown';
        // Page identity belongs in the shared field. A distinct course/level headline
        // remains answer content; a repeated event/article/member page title does not.
        const title = result.headline && result.headline !== result.subject ? result.headline
            : contextual ? '' : result.subject || strings.contextClarify;
        const heading = title ? node('h3', title) : null;
        if(heading) {heading.tabIndex=-1;target.append(heading);}
        if(result.status?.label) {const status=node('p',result.status.label);status.className='sa-context-status';target.append(status);}
        if (result.message) target.append(node('p', result.message));
        const facts = node('dl'); facts.className = 'sa-context-facts';
        for(const fact of result.facts || []) {
            const value = node('dd', fact.value); if(fact.lang) value.lang = fact.lang;
            if(fact.note) value.append(node('small',fact.note));
            facts.append(node('dt',fact.label), value);
        }
        if(facts.children.length) target.append(facts);
        const actions = node('div'); actions.className = 'sa-context-actions'; actions.append(...(result.actions || []).map(action)); target.append(actions);
        if(contextual)panel.salsanorInsights?.answer(target,JSON.stringify([result.subject,result.answer_title,result.facts]));
        if(result.source?.url) {const link = node('a',result.source.label); link.href = result.source.url; link.dataset.saAction='source'; link.className='sa-context-source'; target.append(link);}
        if(result.context?.type==='unknown')scopeLabel();
        if(result.context && result.context.type !== 'unknown') scopeLabel(result.subject);
        const focusTarget = heading || target.closest('[data-view]')?.querySelector('h2') || target;
        focusTarget.tabIndex=-1; focusTarget.focus({preventScroll:true});
        clearTimeout(timer);
        if(Number.isFinite(result.now) && Number.isFinite(result.expires_at)) {
            expiry = performance.now() + Math.max(0,Math.min(60000,(result.expires_at-result.now)*1000));
            timer = setTimeout(() => { clear(); }, Math.max(0,expiry-performance.now()));
        }
    }
    async function load(intent = 'overview', button) {
        cancel(); const r = route();
        if(disposed || !opened || !r || all) return;
        const token = generation, currentKey = key(), started = performance.now(), controller = request = new AbortController(); let deadline;
        const control = button || (!menu.hidden ? menu.firstElementChild : undefined);
        // The search form is hidden on contextual home, so its live region cannot announce this wait.
        const status = control ? contextStatus : panel.querySelector('[data-ask-status]');
        contextStatus.textContent='';
        const done = beginLoading(status,strings.loading,controller.signal,undefined,control);
        try {
            const result = await Promise.race([
                (async()=>{const response = await fetch(panel.dataset.contextHelpUrl,{method:'POST',credentials:'same-origin',cache:'no-store',signal:controller.signal,
                    headers:{'Content-Type':'application/json'},body:JSON.stringify({url:r.url,lang:r.lang,intent})});
                    if(!response.ok) throw Error('Page help unavailable'); return response.json();})(),
                new Promise((resolve,reject)=>{deadline=setTimeout(()=>{controller.abort();reject(Error('Page help timeout'));},10000);})
            ]);
            if(token!==generation || !opened || controller.signal.aborted || currentKey!==key() || all) return;
            const ttl = Math.min(60000,(result.expires_at-result.now)*1000)-(performance.now()-started);
            if(!Number.isFinite(ttl) || ttl<=0 || result.context?.language!==panel.lang) throw Error('Expired help');
            expiry = performance.now()+ttl;
            if(intent==='overview') {
                const focused=[...menu.children].indexOf(document.activeElement);
                menu.replaceChildren(...(result.actions || []).map(action)); menu.hidden = !menu.children.length;
                homeContext(!menu.hidden && result.context?.type!=='unknown');
                if(focused>=0)(menu.children[Math.min(focused,menu.children.length-1)] || panel.querySelector('[data-ask] textarea')).focus({preventScroll:true});
                scopeLabel(result.context?.type==='unknown' ? '' : result.subject || strings.contextPage);
                if(!menu.hidden && result.context?.type!=='unknown')void panel.salsanorInsights?.measure('context_shown');
                timer=setTimeout(()=>void load(),ttl);
            } else {result.expires_at=result.now+ttl/1000;navigate('faq',{scope:'all',result});}
        } catch {
            if(token===generation && opened && currentKey===key()) {
                const restoreFocus=menu.contains(document.activeElement);
                menu.replaceChildren();menu.hidden=true;homeContext(false);scopeLabel();status.textContent=strings.contextError;
                if(restoreFocus) {status.tabIndex=-1;status.focus();}
            }
        } finally {clearTimeout(deadline);done();if(token===generation)request=undefined;}
    }
    toggle?.addEventListener('click',()=>{
        all=!all;clear();scopeLabel(all?'':strings.contextPage);
        panel.dispatchEvent(new CustomEvent('assistant_help_scope_changed'));
        navigate(all ? 'faq' : 'home', all ? {scope:'all',focusSearch:true} : {});
    });
    panel.addEventListener('panel_opened',()=>{opened=true;if(signature!==key())all=false;signature=key();scopeLabel();void load();});
    panel.addEventListener('panel_closed',()=>{opened=false;clear();scope.hidden=true;});
    panel.addEventListener('assistant_context_changed',event=>{
        if(!opened)return;
        const next=key();
        if(signature!==next || document.hidden) { signature=next;all=false;clear();scopeLabel();panel.dispatchEvent(new CustomEvent('assistant_help_scope_changed'));if(!document.hidden && panel.dataset.active==='home')void load(); }
        // A freshly validated unknown page invalidates an existing title too.
        // Ignore the temporary unknown snapshot emitted while a refresh is pending.
        else if(!all && event.detail?.type==='unknown' && Number.isFinite(event.detail.expires_at)) clear();
    });
    window.addEventListener('pagehide',clear);
    window.addEventListener('pageshow',event=>{if(event.persisted && opened){clear();if(panel.dataset.active==='home')void load();}});
    const tick=setInterval(()=>{
        if(!opened)return;
        if(key()!==signature || document.hidden) { signature=key();all=false;clear();scopeLabel();panel.dispatchEvent(new CustomEvent('assistant_help_scope_changed'));if(!document.hidden&&panel.dataset.active==='home')void load(); }
        // Navigating cancels request timers, but the shared header still expires.
        else if(expiry && performance.now()>=expiry) {clear();if(panel.dataset.active==='home')void load();}
    },500);
    const dispose=()=>{disposed=true;clear();clearInterval(tick);scope.hidden=true;};
    panel.addEventListener('assistant_disabled',dispose);
    return {render, cancel, generalResult(){all=true;scopeLabel();}, url:()=>!all ? route()?.url || '' : '', show(view) {
        cancel();
        activeResult=undefined;
        if(opened && view==='home') {if(!all)void load();else homeContext(false);}
    }};
}
