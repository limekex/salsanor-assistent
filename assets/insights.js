// Local, optional aggregates. Never copy an internal event or DOM text into analytics.
const values = {
    panel_opened:[''], context_shown:[''],
    action_selected:['courses','details','level','registration','membership','contact','faq','events','rhythm','search','context','source'],
    answer_rated:['helpful','unhelpful'], invitation_shown:[''], invitation_opened:[''], invitation_dismissed:['not_now','disabled'], guide_completed:['courses'],
};
export function connectInsights(panel, {strings}) {
    let stopped=false, view='', answerKey='', generation=0;
    const seen=new Set(), requests=new Set(), ratings=new Map();
    let activeRating;
    let footer=panel.querySelector('.sa-panel-footer');
    // Older cached markup can still use the new compact footer.
    if(!footer) {
        const note=panel.querySelector('.sa-panel > [data-orchestra-open]');
        if(note){footer=document.createElement('div');footer.className='sa-panel-footer';note.before(footer);footer.append(note);}
    }
    const enabled=()=>!stopped && panel.dataset.searchStatistics==='true' && !!panel.dataset.insightsUrl;
    const route=()=>panel.salsanorContext?.request();
    const identity=()=>JSON.stringify(route() || null);
    let routeKey=identity();
    function clearAnswer() {
        const focused=activeRating?.group.contains(document.activeElement), target=activeRating?.target;
        activeRating?.group.remove();activeRating=undefined;answerKey='';
        if(focused && panel.querySelector('.sa-dialog')?.open) {
            const heading=target?.isConnected && !target.closest('[hidden]') ? target.closest('[data-view]')?.querySelector('h2') : null;
            const fallback=heading || panel.querySelector('.sa-header h2');
            if(fallback){fallback.tabIndex=-1;fallback.focus({preventScroll:true});}
        }
    }
    function reset() {clearAnswer();seen.clear();ratings.clear();view='';generation++;}
    function beginView(next) {clearAnswer();if(next!==view){seen.clear();ratings.clear();view=next;generation++;}}
    async function measure(event,value='',invitation=null) {
        if(!enabled() || document.hidden || !values[event]?.includes(value))return false;
        const tipEvent=event.startsWith('invitation_');
        if(tipEvent) {
            if(!invitation || !panel.contains(invitation) || !invitation.classList.contains('sa-invitation') || invitation.hidden
                || !invitation.getClientRects().length || panel.querySelector('.sa-dialog')?.open || !/^\d+$/.test(invitation.dataset.invitationSequence || ''))return false;
        } else if(!panel.querySelector('.sa-dialog')?.open)return false;
        if(routeKey!==identity()){routeKey=identity();reset();}
        const key=event+'|'+(event==='answer_rated' ? answerKey : tipEvent ? invitation.dataset.invitationSequence+'|'+value : value);
        if(seen.has(key) || seen.size>=64)return false;
        seen.add(key);
        const snapshot=route(), controller=new AbortController();requests.add(controller);
        const timeout=setTimeout(()=>controller.abort(),4000);
        try {
            const response=await fetch(panel.dataset.insightsUrl,{method:'POST',credentials:'same-origin',cache:'no-store',keepalive:true,signal:controller.signal,
                headers:{'Content-Type':'application/json'},body:JSON.stringify({schema:1,event,value,lang:panel.lang,context_url:snapshot?.url || ''})});
            if(!response.ok)return false;
            const data=await response.json();
            if(data.accepted!==true || !enabled() || controller.signal.aborted)return false;
            const measured=data.measurement;
            // Only the server's bounded, revalidated categories may leave this module.
            if(measured?.schema!==1 || measured.event!==event || measured.value!==value || !['nb','en','es'].includes(measured.language)
                || !['unknown','home','courses','course','event','faq','article','membership'].includes(measured.page_type))return false;
            panel.dispatchEvent(new CustomEvent('assistant_usage_measured',{bubbles:true,detail:{schema:1,event,value,language:measured.language,page_type:measured.page_type}}));
            return true;
        } catch {return false;} finally {clearTimeout(timeout);requests.delete(controller);}
    }
    function answer(target,key) {
        clearAnswer();
        if(!enabled() || !strings.rateAnswer || !footer || !target.isConnected)return;
        answerKey=String(key);
        const group=document.createElement('div');group.className='sa-answer-rating';group.setAttribute('role','group');group.setAttribute('aria-label',strings.rateAnswer);
        const caption=document.createElement('span');caption.className='sa-rating-caption';caption.textContent=strings.rateAnswer;
        const status=document.createElement('span');status.setAttribute('role','status');status.tabIndex=-1;
        const buttons=[]; const rated='answer_rated|'+answerKey;
        for(const [value,title] of [['helpful',strings.helpful],['unhelpful',strings.unhelpful]]) {
            const button=document.createElement('button');button.type='button';button.dataset.rating=value;button.setAttribute('aria-label',title);button.title=title;
            button.innerHTML='<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
                +'<g'+(value==='unhelpful'?' transform="rotate(180 12 12)"':'')+'><path d="M7 10H3v11h4zM7 10l5-8c2 0 3 2 2 5l-1 3h6a2 2 0 0 1 2 2l-2 7a3 3 0 0 1-3 2H7z"/></g></svg>';
            if(seen.has(rated))button.setAttribute('aria-disabled','true');
            button.addEventListener('click',async()=>{
                if(button.getAttribute('aria-disabled')==='true')return;
                buttons.forEach(b=>b.setAttribute('aria-disabled','true'));
                const current=generation; const saved=await measure('answer_rated',value);
                if(current===generation){ratings.set(rated,saved);finishRating(rated,saved);}
            });buttons.push(button);
        }
        group.append(caption,...buttons,status);footer.prepend(group);activeRating={group,status,buttons,caption,rated,target};
        if(ratings.has(rated))finishRating(rated,ratings.get(rated));
    }
    function finishRating(rated,saved) {
        if(activeRating?.rated!==rated)return;
        const {group,status,buttons,caption}=activeRating, focused=group.contains(document.activeElement);
        caption.remove();
        buttons.forEach(button=>button.remove());
        status.textContent=saved?strings.ratingSaved:strings.ratingUnavailable;
        // Replacing a keyboard-activated control must not drop focus onto the page.
        if(focused)status.focus({preventScroll:true});
    }
    // Capture before navigation handlers replace the view, preserving the old view's dedupe set.
    panel.addEventListener('click',event=>{
        if(event.button!==0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey)return;
        const control=event.target.closest('[data-sa-action], [data-go], [data-page-toggle]');
        if(!control || control.closest('[hidden]') || control.disabled || control.getAttribute('aria-disabled')==='true')return;
        const value=control.dataset.saAction || (control.hasAttribute('data-page-toggle')?'search':control.dataset.go);
        void measure('action_selected',value);
    },true);
    panel.addEventListener('panel_opened',()=>{routeKey=identity();reset();beginView('home');void measure('panel_opened');});
    panel.addEventListener('panel_closed',reset);
    panel.addEventListener('assistant_context_changed',()=>{if(routeKey!==identity()){routeKey=identity();reset();}});
    window.addEventListener('pageshow',event=>{if(event.persisted){routeKey=identity();reset();}});
    panel.addEventListener('assistant_disabled',()=>{stopped=true;reset();for(const request of requests)request.abort();});
    return Object.freeze({measure:(event,value)=>measure(event,value),invitation:(node,event,value)=>event.startsWith('invitation_')?measure(event,value,node):false,beginView,answer,clearAnswer});
}
