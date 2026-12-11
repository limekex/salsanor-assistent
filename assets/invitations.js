import {invitationHistory, validPolicy, HISTORY_KEY} from './invitation-history.js?v=0.12.4';
import {validWeightedItems} from './invitation-rotation.js?v=0.12.4';

const TEXT = {
    nb:{title:'Et tips fra SalsaNor',notNow:'Ikke nå',off:'Slå av tips',on:'Slå på tips',pause:'Pause bevegelser',resume:'Gjenoppta bevegelser',preferences:'Assistentvalg',loading:'Kontrollerer …',expired:'Tipset er ikke lenger tilgjengelig.',localOnly:'Valget kunne ikke lagres for senere besøk.',offSaved:'Tips er slått av.',onSaved:'Tips er slått på. Tidligere pauser og frekvensgrenser gjelder fortsatt.'},
    en:{title:'A tip from SalsaNor',notNow:'Not now',off:'Turn off tips',on:'Turn on tips',pause:'Pause motion',resume:'Resume motion',preferences:'Assistant preferences',loading:'Checking …',expired:'This tip is no longer available.',localOnly:'The preference could not be saved for later visits.',offSaved:'Tips are turned off.',onSaved:'Tips are on. Existing cooldowns and frequency limits still apply.'},
    es:{title:'Un consejo de SalsaNor',notNow:'Ahora no',off:'Desactivar consejos',on:'Activar consejos',pause:'Pausar movimientos',resume:'Reanudar movimientos',preferences:'Preferencias del asistente',loading:'Comprobando …',expired:'Este consejo ya no está disponible.',localOnly:'No se pudo guardar la preferencia para futuras visitas.',offSaved:'Consejos desactivados.',onSaved:'Consejos activados. Siguen vigentes las pausas y los límites de frecuencia anteriores.'},
};
const ICONS={
    link:'<path d="M14 3h7v7m0-7L10 14"/><path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-5"/>',
    help:'<path d="M21 11a8 8 0 0 1-8 8H8l-5 3V11a9 9 0 0 1 18 0Z"/><path d="M8 10h8m-8 4h5"/>',
    snooze:'<path d="M10 3a9 9 0 1 0 11 12 8 8 0 0 1-11-12Z"/><path d="M15 3h6l-6 6h6"/>',
    off:'<path d="m3 3 18 18M6.3 6.3A6 6 0 0 0 6 8v5l-2 4h13M10 2.4A6 6 0 0 1 18 8v4m-8 9h4"/>',
    busy:'<path d="M12 3a9 9 0 1 1-9 9"/>',
};
function iconButton(node,label,icon,busy=false){
    node.setAttribute('aria-label',label);node.title=label;node.toggleAttribute('aria-busy',busy);
    if(busy)node.setAttribute('aria-busy','true');
    node.innerHTML='<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'+ICONS[icon]+'</svg>';
}

export function connectInvitations(panel, {open, preferences}) {
    let text = TEXT[panel.lang] || TEXT.nb;
    const launcher = panel.querySelector('.sa-launcher');
    const endpoint = (()=>{
        if(panel.dataset.invitationsUrl)return panel.dataset.invitationsUrl;
        if(!panel.dataset.contextUrl)return null;
        const url=new URL(panel.dataset.contextUrl,location.href);
        if(url.searchParams.has('rest_route'))url.searchParams.set('rest_route',url.searchParams.get('rest_route').replace(/\/context$/, '/invitations'));
        else url.pathname=url.pathname.replace(/\/context$/, '/invitations');
        return url.href;
    })();
    const nonce = panel.dataset.invitationNonce;
    let storage; try {storage=localStorage;} catch { /* Automatic invitations stay off. */ }
    const history = invitationHistory({storage,locks:navigator.locks,disabled:()=>preferences.current().tipsDisabled});
    const element = (tag, value, className='') => {const node=document.createElement(tag);node.textContent=value;node.className=className;return node;};
    const button = (value, action) => {const node=element('button',value);node.type='button';node.addEventListener('click',action);return node;};
    const announcer=element('span','','sa-visually-hidden');announcer.setAttribute('role','status');panel.append(announcer);
    const box=element('section','','sa-invitation');box.hidden=true;box.setAttribute('aria-label',text.title);
    const message=element('p',''),controls=element('div','','sa-invitation-actions');
    const action=button('',()=>void activate()),dismiss=button(text.notNow,()=>void dismissTip()),disable=button(text.off,()=>disableTips());
    iconButton(dismiss,text.notNow,'snooze');iconButton(disable,text.off,'off');
    const content=element('div','','sa-invitation-content');
    action.className='sa-invitation-primary';controls.append(action,dismiss,disable);content.append(message,controls);box.append(content);panel.append(box);
    const choices=element('div','','sa-visitor-preferences');choices.setAttribute('role','group');choices.setAttribute('aria-label',text.preferences);
    // A modal makes outside live regions inert. Announce preference changes inside it.
    const preferenceStatus=element('span','','sa-visually-hidden');preferenceStatus.setAttribute('role','status');
    const tipsButton=button('',()=>{
        const next=!preferences.current().tipsDisabled, saved=preferences.set('tipsDisabled',next);
        preferenceStatus.textContent=saved?(next?text.offSaved:text.onSaved):text.localOnly;
    });
    const motionButton=button('',()=>{const saved=preferences.set('motionPaused',!preferences.current().motionPaused);preferenceStatus.textContent=saved?'':text.localOnly;});
    choices.append(tipsButton,motionButton,preferenceStatus);panel.querySelector('[data-view="home"]')?.append(choices);
    function renderPreferences() {
        const pref=preferences.current();tipsButton.textContent=pref.tipsDisabled?text.on:text.off;
        motionButton.textContent=pref.motionPaused?text.resume:text.pause;
    }
    renderPreferences();
    let stopped=false,suspended=false,orchestra=false,quiet=false,visible=null,busy=false,request,policy,signature='',elapsed=0,lastTick=performance.now(),nextRead=0,lastTouch=0,validUntil=null,closeAt=0,epoch=0,sequence=0;
    const dirty=new Set();
    const route=()=>panel.salsanorContext?.request();
    const identity=()=>JSON.stringify(route()||null);
    const showing=()=>!box.hidden;
    // Some platforms pause performance.now() during system sleep. Either clock may expire a lease.
    const expired=deadline=>!deadline||performance.now()>=deadline.monotonic||Date.now()>=deadline.wall;
    function blocked() {
        if(stopped||suspended||quiet||panel.hidden||document.hidden||!document.hasFocus()||preferences.current().tipsDisabled||orchestra
            ||panel.classList.contains('sa-shortcuts-open')||document.querySelector('dialog[open],.awb-off-canvas-wrap.awb-show'))return true;
        const focused=document.activeElement;
        if(focused?.matches('input,textarea,select,[contenteditable]:not([contenteditable="false"])') || focused?.isContentEditable)return true;
        for(const form of dirty){if(form.isConnected)return true;dirty.delete(form);}
        return false;
    }
    function hide(restore=false) {
        if(showing())panel.dispatchEvent(new CustomEvent('invitation_attention_end'));
        const focused=box.contains(document.activeElement);box.hidden=true;visible=null;announcer.textContent='';
        if(restore&&focused&&!suspended&&!document.hidden&&document.hasFocus()&&!panel.hidden
            &&!panel.classList.contains('sa-shortcuts-open')&&!document.querySelector('dialog[open],.awb-off-canvas-wrap.awb-show'))launcher.focus({preventScroll:true});
    }
    function cancel() {epoch++;request?.abort();request=undefined;busy=false;}
    function invalidate() {
        cancel();hide(true);elapsed=0;policy=undefined;nextRead=0;validUntil=null;lastTick=performance.now();preferenceStatus.textContent='';
        text=TEXT[panel.lang]||TEXT.nb;box.setAttribute('aria-label',text.title);choices.setAttribute('aria-label',text.preferences);
        iconButton(dismiss,text.notNow,'snooze');iconButton(disable,text.off,'off');renderPreferences();
    }
    function position() {
        if(!showing())return;
        const viewport=window.visualViewport,w=viewport?.width||innerWidth,h=viewport?.height||innerHeight,x=viewport?.offsetLeft||0,y=viewport?.offsetTop||0;
        box.style.width=Math.min(320,w-24)+'px';box.style.maxHeight=Math.max(80,h-24)+'px';
        const figure=launcher.querySelector('[data-figure]'),figureRect=figure?.getBoundingClientRect();
        const rect=figureRect?.height?figureRect:launcher.getBoundingClientRect(),bounds=box.getBoundingClientRect(),left=panel.dataset.corner?.endsWith('left');
        const anchorY=rect.bottom-rect.height*(policy?.bubble_height_percent??60)/100;
        let px=left?rect.right+12:rect.left-bounds.width-12,py=anchorY-bounds.height/2;
        box.dataset.side=left?'left':'right';
        if(px<x+12||px+bounds.width>x+w-12){
            px=x+w-bounds.width-12;py=rect.top-bounds.height-12;box.dataset.side='bottom';
            if(py<y+12&&rect.bottom+12+bounds.height<=y+h-12){py=rect.bottom+12;box.dataset.side='top';}
        }
        box.style.left=Math.max(x+12,Math.min(x+w-bounds.width-12,px))+'px';
        box.style.top=Math.max(y+12,Math.min(y+h-bounds.height-12,py))+'px';
        const placed=box.getBoundingClientRect();
        box.style.setProperty('--sa-tip-tail-x',Math.max(20,Math.min(placed.width-24,rect.left+rect.width/2-placed.left))+'px');
        box.style.setProperty('--sa-tip-tail-y',Math.max(20,Math.min(placed.height-24,anchorY-placed.top))+'px');
    }
    function measure(event,value='') {void panel.salsanorInsights?.invitation(box,event,value);}
    function display(data, key, deadline) {
        visible={...data.invitation,key};validUntil=deadline;closeAt=performance.now()+data.policy.display_seconds*1000;
        message.textContent=visible.text;iconButton(action,visible.action.label,visible.action.kind==='help'?'help':'link');action.removeAttribute('aria-disabled');box.lang=visible.lang;
        box.dataset.invitationSequence=String(++sequence);
        box.hidden=false;position();announcer.textContent=visible.text;measure('invitation_shown');
        panel.dispatchEvent(new CustomEvent('invitation_attention'));
    }
    async function read(id) {
        const snapshot=route();if(!snapshot||!endpoint)return null;
        const key=JSON.stringify(snapshot),pending=new AbortController();request?.abort();request=pending;
        const started=performance.now(),wallStarted=Date.now(),timeout=setTimeout(()=>pending.abort(),8000);
        try {
            const response=await fetch(endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',signal:pending.signal,
                headers:{'Content-Type':'application/json',...(nonce?{'X-WP-Nonce':nonce}:{})},body:JSON.stringify({...snapshot,...(id?{id}:{})})});
            if(!response.ok)throw Error('Invitation unavailable');const data=await response.json();
            if(request!==pending||pending.signal.aborted||key!==identity()||!validPolicy(data.policy)||data.schema!==1||typeof data.enabled!=='boolean'
                ||!Number.isFinite(data.now)||!Number.isFinite(data.expires_at))return null;
            const lifetime=Math.min(60,Math.max(0,data.expires_at-data.now))*1000;
            const deadline={monotonic:started+lifetime,wall:wallStarted+lifetime};
            if(expired(deadline))return null;
            const invitations=data.invitations===undefined?(data.invitation?[{...data.invitation,weight:data.invitation.weight??1}]:[]):data.invitations;
            if(!validWeightedItems(invitations))return null;
            for(const item of invitations){
                if(!/^[a-zA-Z0-9_-]{1,64}$/.test(item.id)||!/^[a-f0-9]{64}$/.test(item.revision)||item.lang!==panel.lang||typeof item.text!=='string'||!item.text
                    ||typeof item.action?.label!=='string'||!['help','link','registration'].includes(item.action.kind))return null;
                if(item.action.kind==='link'){const url=new URL(item.action.url,location.href);if(url.origin!==location.origin||!['https:','http:'].includes(url.protocol))return null;}
                if(item.action.kind==='registration'){const url=new URL(item.action.url);if(url.protocol!=='https:'||url.username||url.password||(url.port&&url.port!=='443'))return null;}
            }
            if(id&&invitations.some(item=>item.id!==id))return null;
            data.invitations=invitations;data.invitation=invitations[0]??null;
            return {data,key,deadline};
        } catch {return null;} finally {clearTimeout(timeout);if(request===pending)request=undefined;}
    }
    async function tick() {
        const time=performance.now(),delta=Math.min(1500,Math.max(0,time-lastTick));lastTick=time;
        const key=identity();if(key!==signature){invalidate();signature=key;}
        if(blocked()){elapsed=0;if(showing())hide(true);if(busy)cancel();return;}
        if(showing()){
            // Let people finish reading/using a focused or hovered tip; source validity still wins.
            if(box.matches(':hover')||box.contains(document.activeElement))closeAt+=delta;
            if(expired(validUntil)||time>=closeAt){hide(true);return;}
            position();return;
        }
        elapsed+=delta;
        if(!history.available()||!route()||busy)return;
        busy=true;const generation=epoch;
        try {
            if(time-lastTouch>=15000){lastTouch=time;await history.touch();}
            if(generation!==epoch||blocked()||key!==identity()||time<nextRead)return;
            if(policy&&(elapsed<policy.delay_seconds*1000||!await history.allowed(policy)))return;
            if(generation!==epoch||blocked()||key!==identity())return;
            const result=await read();if(generation!==epoch)return;
            if(!result||blocked()||result.key!==signature){nextRead=performance.now()+60000;return;}
            const {data,deadline}=result;policy=data.policy;
            // A configured short delay must not be stretched by the normal polling interval.
            nextRead=performance.now()+(data.enabled?Math.min(15000,Math.max(0,policy.delay_seconds*1000-elapsed)||15000):300000);
            if(!data.enabled||!data.invitations.length||elapsed<policy.delay_seconds*1000)return;
            await history.claimFrom(policy,data.invitations,()=>generation===epoch&&!blocked()&&identity()===result.key
                &&elapsed>=policy.delay_seconds*1000&&!expired(deadline),invitation=>display({...data,invitation},result.key,deadline));
        } finally {if(generation===epoch)busy=false;}
    }
    async function dismissTip() {
        if(!visible)return;measure('invitation_dismissed','not_now');quiet=true;hide(true);cancel();await history.dismiss(policy);
    }
    function disableTips() {
        if(visible)measure('invitation_dismissed','disabled');quiet=true;hide(true);cancel();
        const saved=preferences.set('tipsDisabled',true);announcer.textContent=saved?text.offSaved:text.localOnly;
    }
    async function activate() {
        if(!visible||busy)return;const chosen=visible,generation=epoch;busy=true;action.setAttribute('aria-disabled','true');iconButton(action,text.loading,'busy',true);
        const fresh=await read(chosen.id);if(generation!==epoch)return;busy=false;
        if(!visible||visible!==chosen||blocked())return;
        if(!fresh?.data.enabled||fresh.key!==identity()||fresh.data.invitation?.id!==chosen.id||fresh.data.invitation.revision!==chosen.revision||expired(validUntil)||expired(fresh.deadline)){
            hide(true);announcer.textContent=text.expired;return;
        }
        measure('invitation_opened');quiet=true;hide();
        if(fresh.data.invitation.action.kind==='help')open();else location.assign(fresh.data.invitation.action.url);
    }
    panel.addEventListener('assistant_preferences_changed',()=>{renderPreferences();invalidate();});
    panel.addEventListener('panel_opened',()=>{quiet=true;invalidate();void history.quietSession();});
    panel.addEventListener('orchestra_opened',()=>{orchestra=true;quiet=true;invalidate();void history.quietSession();});
    panel.addEventListener('orchestra_closed',()=>{orchestra=false;});
    document.addEventListener('input',event=>{if(!panel.contains(event.target)){dirty.add(event.target.closest('form')||event.target);invalidate();}},true);
    document.addEventListener('reset',event=>{dirty.delete(event.target);invalidate();},true);
    document.addEventListener('focusin',()=>{if(blocked()){elapsed=0;hide();cancel();}},true);
    document.addEventListener('visibilitychange',invalidate);
    window.addEventListener('blur',invalidate);window.addEventListener('focus',invalidate);
    window.addEventListener('pagehide',()=>{suspended=true;invalidate();});
    window.addEventListener('pageshow',()=>{suspended=false;invalidate();});
    window.addEventListener('storage',event=>{if(event.key===HISTORY_KEY||event.key===null){if(showing())hide(true);}});
    window.addEventListener('resize',position);window.visualViewport?.addEventListener('resize',position);window.visualViewport?.addEventListener('scroll',position);
    box.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();event.stopPropagation();void dismissTip();}});
    // External Avada triggers are covered too; do not observe the assistant's own animated DOM.
    const menuObserver=new MutationObserver(()=>{if(blocked()&&showing())hide(true);});
    menuObserver.observe(document.body,{attributes:true,subtree:true,attributeFilter:['class','open']});
    const timer=setInterval(()=>void tick(),1000);
    panel.addEventListener('assistant_disabled',()=>{stopped=true;invalidate();clearInterval(timer);menuObserver.disconnect();choices.hidden=true;});
    void tick();
    return Object.freeze({close:()=>hide(true)});
}
