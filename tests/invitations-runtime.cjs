// Actual WordPress markup/modules with controlled server responses and browser clock.
// Rive is replaced by a recording adapter; this is not a visual animation/AT acceptance test.
const {chromium}=require('playwright'),AxeBuilder=require('@axe-core/playwright').default,assert=require('node:assert/strict'),fs=require('node:fs/promises');
const base='http://127.0.0.1:9418',out='verification/invitations',HISTORY='salsanor.invitation-history.v1',PREFS='salsanor.assistant-preferences.v1';
const policy={delay_seconds:45,max_per_session:1,cooldown_hours:24,max_per_week:2,repeat_days:30,dismiss_days:7,display_seconds:20};
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const fixture=JSON.parse(await fs.readFile('/tmp/sa-invitations-fixture-state.json','utf8')),checks=[],audits=[],errors=[];
 const check=(ok,name)=>{assert.ok(ok,name);checks.push(name);};
 async function scenario({width=1280,lang='nb',reduced=false,seed,unavailable=false,overrides={},historySeed}={}) {
  const context=await browser.newContext({viewport:{width,height:900},reducedMotion:reduced?'reduce':'no-preference'}),page=await context.newPage();
  page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
  const state={requests:[],metrics:[],enabled:true,valid:true,revision:'a'.repeat(64),kind:'registration',url:'https://registration.example.invalid/course',ttl:60,hold:null,pool:null};
  await page.clock.install({time:new Date('2026-12-11T11:00:00Z')});await page.clock.pauseAt(new Date('2026-12-11T11:00:01Z'));
  await context.addInitScript(({seed,unavailable,PREFS,HISTORY,historySeed})=>{
   window.riveCalls=[];
   if(historySeed)localStorage.setItem(HISTORY,JSON.stringify(historySeed));
   if(seed)localStorage.setItem(PREFS,JSON.stringify(seed));
   if(unavailable)Object.defineProperty(navigator,'locks',{value:undefined});
  },{seed,unavailable,PREFS,HISTORY,historySeed});
  await context.route('**/*',async route=>{
   const req=route.request(),url=decodeURIComponent(req.url());
   if(url==='https://registration.example.invalid/course')return route.fulfill({contentType:'text/html',body:'<!doctype html><title>Registration fixture</title><p>Test destination</p>'});
   if(!url.startsWith(base+'/'))return route.abort();
   if(/\/rive\/adapter\.js/.test(url))return route.fulfill({contentType:'text/javascript',body:'export async function mount(){return {handle:(type)=>window.riveCalls.push(type),destroy:()=>window.riveCalls.push("destroy")};}'});
   if(/\/invitations(?:$|[&?])/.test(url)){
    const body=req.postDataJSON();state.requests.push(body);if(state.hold)await state.hold;
    if(state.pool){
     const invitations=state.enabled&&state.valid?state.pool.filter(item=>!body.id||item.id===body.id):[];
     return route.fulfill({json:{schema:1,enabled:state.enabled,policy:{...policy,...overrides},now:1000,expires_at:1000+state.ttl,invitation:invitations[0]??null,invitations}}).catch(()=>{});
    }

    return route.fulfill({json:{schema:1,enabled:state.enabled,policy:{...policy,...overrides},now:1000,expires_at:1000+state.ttl,
     invitation:state.enabled&&state.valid?{id:'runtime-tip',revision:state.revision,type:'activity',lang,text:{nb:'Visste du at ny kursrekke starter om bare 9 dager?',en:'Did you know? The next course starts in just 9 days.',es:'¿Sabías que el próximo curso empieza en solo 9 días?'}[lang],action:{kind:state.kind,label:{nb:'Meld deg på nå',en:'Sign up now',es:'Inscríbete ahora'}[lang],...(state.url?{url:state.url}:{})}}:null}}).catch(()=>{});
   }
   if(/\/insights(?:$|[&?])/.test(url)){state.metrics.push(req.postDataJSON());return route.fulfill({json:{accepted:true}});}
   return route.continue();
  });
  await page.goto(fixture.pages[lang].url,{waitUntil:'networkidle'});
  const panel=page.locator('#salsanor-assistent'),box=panel.locator('.sa-invitation');await box.waitFor({state:'attached'});
  await panel.evaluate((n,lang)=>{n.dataset.searchStatistics='true';n.lang=lang;n.dataset.siteLang=lang;},lang);
  const advance=async ms=>{for(let left=ms;left>0;left-=1000){await page.clock.runFor(Math.min(left,1000));await new Promise(r=>setTimeout(r,15));}};
  const show=async()=>{await advance(46000);await box.waitFor({state:'visible'});};
  return {context,page,panel,box,state,advance,show};
 }
 try {
  {
   const yesterday=Date.parse('2026-12-10T10:00:00Z');
   const s=await scenario({historySeed:{v:1,lastActive:yesterday,count:1,dismissed:false,sessionIds:['heavy'],shown:[{id:'heavy',at:yesterday}],snoozeUntil:0}});
   const make=(id,weight)=>({id,weight,revision:'a'.repeat(64),type:'help',lang:'nb',text:'Tips '+id,action:{kind:'help',label:'Vis hjelp'}});
   s.state.pool=[make('heavy',100),make('alternative',25)];await s.show();
   check((await s.box.textContent()).includes('Tips alternative'),'A repeat-paused high-weight message lets a lower-weight invitation appear');
   check(await s.page.evaluate(key=>JSON.parse(localStorage.getItem(key)).shown.at(-1).id==='alternative',HISTORY),'Only the visible weighted choice consumes history');
   await s.box.locator('.sa-invitation-primary').click();await s.panel.locator('.sa-dialog[open]').waitFor();
   check(s.state.requests.at(-1).id==='alternative','Weighted action validates the displayed ID, never the pool leader');await s.context.close();
  }
  {
   const s=await scenario();s.state.pool=[{id:'bad',weight:0}];await s.advance(65000);
   check(!await s.box.isVisible()&&!s.state.metrics.length,'Malformed weighted pools never display or produce statistics');await s.context.close();
  }
  for(const height of [20,60,85]) {
   const s=await scenario({overrides:{delay_seconds:10,bubble_height_percent:height}});
   await s.advance(9000);check(!await s.box.isVisible(),'Ten-second delay is not early at height '+height);
   await s.advance(2000);await s.box.waitFor({state:'visible'});
   const figure=await s.panel.locator('[data-figure]').boundingBox(),bubble=await s.box.boundingBox();
   const targetY=Math.max(12,Math.min(900-bubble.height-12,figure.y+figure.height*(1-height/100)-bubble.height/2));
   check(Math.abs(bubble.y-targetY)<2,'Bubble follows configured figure height and screen bounds '+height);
   if(height===60){check(bubble.y+bubble.height/2<figure.y+figure.height/2,'Default bubble is above the figure midpoint');await s.page.screenshot({path:out+'/bubble-height-60.png'});}
   await s.context.close();
  }
  for(const [lang,width] of [['nb',1280],['en',390],['es',390]]){
   const s=await scenario({lang,width});const {page,panel,box,state}=s;
   await s.advance(44000);check(!await box.isVisible(),'No early invitation '+lang);
   await s.advance(2000);await box.waitFor({state:'visible'});
   check(!await panel.locator('.sa-dialog').evaluate(n=>n.open),'Automatic bubble never opens help '+lang);
   check(await page.evaluate(()=>document.activeElement===document.body),'Automatic bubble never moves focus '+lang);
   check((await page.evaluate(()=>window.riveCalls)).filter(x=>x==='invitation_attention').length===1,'One attention wave '+lang);
   check(await box.getAttribute('lang')===lang,'Explicit bubble language '+lang);
   check(await box.locator('button').evaluateAll(nodes=>nodes.length===3&&nodes.every(n=>!n.textContent.trim()&&n.getAttribute('aria-label')&&n.title&&n.querySelector('svg[aria-hidden="true"]')&&n.getBoundingClientRect().width>=44&&n.getBoundingClientRect().height>=44)),'Icon-only buttons keep accessible names and 44px targets '+lang);
   const rect=await box.boundingBox();check(rect.x>=0&&rect.x+rect.width<=width&&rect.y>=0&&rect.y+rect.height<=900,'Bubble stays in viewport '+lang);
   await page.clock.resume();const audit=await new AxeBuilder({page}).include('.sa-invitation').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();assert.deepEqual(audit.violations,[]);audits.push({lang,width,violations:[],incomplete:audit.incomplete.map(x=>x.id)});
   await page.screenshot({path:out+'/bubble-'+lang+'-'+width+'.png'});await page.clock.pauseAt(new Date(await page.evaluate(()=>Date.now()+1000)));
   check(state.metrics.some(x=>x.event==='invitation_shown'),'Visible invitation measured '+lang);
   check(state.metrics.every(x=>!('id'in x)&&!('text'in x)&&!('visitor_id'in x)),'No invitation text or visitor ID in analytics '+lang);
   if(lang==='nb'){
    await box.getByRole('button',{name:'Ikke nå',exact:true}).focus();await page.keyboard.press('Escape');
    check(!await box.isVisible(),'Escape dismisses bubble');check(await panel.locator('.sa-launcher').evaluate(n=>n===document.activeElement),'Dismiss restores focus to launcher');
    await page.waitForFunction(key=>JSON.parse(localStorage.getItem(key)).dismissed,HISTORY);
    check(state.metrics.some(x=>x.event==='invitation_dismissed'&&x.value==='not_now'),'Not now measured once');
    await page.reload({waitUntil:'networkidle'});await s.advance(120000);check(!await box.isVisible(),'Not now survives a new page load');
   }
   await s.context.close();
  }
  {
   const s=await scenario();await s.show();await s.box.getByRole('button',{name:'Slå av tips',exact:true}).click();
   await s.page.waitForFunction(key=>JSON.parse(localStorage.getItem(key)).tipsDisabled,PREFS);
   await s.page.reload({waitUntil:'networkidle'});await s.advance(120000);check(!await s.box.isVisible(),'Explicit opt-out survives reload');
   await s.panel.locator('.sa-launcher').click();await s.advance(1000);await s.panel.getByRole('button',{name:'Slå på tips',exact:true}).click();
   check(await s.page.evaluate(key=>!JSON.parse(localStorage.getItem(key)).tipsDisabled,PREFS),'Tips can be re-enabled in help');
   await s.context.close();
  }
  for(const mode of ['reduced','paused']){
   const s=await scenario({reduced:mode==='reduced',seed:mode==='paused'?{v:1,tipsDisabled:false,motionPaused:true}:undefined});await s.show();
   check(!(await s.page.evaluate(()=>window.riveCalls)).includes('invitation_attention'),'No wave when motion is '+mode);await s.context.close();
  }
  {
   const s=await scenario({unavailable:true});await s.advance(120000);check(!await s.box.isVisible()&&!s.state.metrics.length,'No reliable tab coordination means no automatic invitation');await s.context.close();
  }
  for(const mode of ['form','menu','dialog','orchestra']){
   const s=await scenario();
   await s.page.evaluate(mode=>{
    if(mode==='form'){const form=document.createElement('form');form.innerHTML='<input aria-label="Test form">';document.body.append(form);form.firstChild.focus();form.firstChild.value='keep';form.firstChild.dispatchEvent(new Event('input',{bubbles:true}));form.firstChild.blur();}
    if(mode==='menu'){const menu=document.createElement('div');menu.className='awb-off-canvas-wrap awb-show';document.body.append(menu);}
    if(mode==='dialog'){const d=document.createElement('dialog');document.body.append(d);d.showModal();}
    if(mode==='orchestra')document.querySelector('#salsanor-assistent').dispatchEvent(new CustomEvent('orchestra_opened'));
   },mode);
   await s.advance(120000);check(!await s.box.isVisible(),'Suppressed during '+mode);
   if(mode==='form')check(await s.page.locator('input[aria-label="Test form"]').inputValue()==='keep','Invitation leaves form contents alone');
   await s.context.close();
  }
  {
   const s=await scenario();await s.panel.locator('.sa-launcher').click();await s.advance(60000);
   check(!await s.box.isVisible(),'Clicking assistant shows help without an invitation');
   await s.panel.locator('[data-close]').click();await s.advance(120000);check(!await s.box.isVisible(),'Using help suppresses tips for the visit');await s.context.close();
  }
  {
   const s=await scenario();await s.show();s.state.valid=false;await s.box.locator('.sa-invitation-primary').click();
   await s.box.waitFor({state:'hidden'});check(!await s.panel.locator('.sa-dialog').evaluate(n=>n.open),'Withdrawn source cannot open an action');
   check(s.state.requests.at(-1).id==='runtime-tip','Action revalidates pinned invitation ID');await s.context.close();
  }
  {
   const s=await scenario();await s.show();s.state.revision='b'.repeat(64);await s.box.locator('.sa-invitation-primary').click();await s.box.waitFor({state:'hidden'});
   check(!await s.panel.locator('.sa-dialog').evaluate(n=>n.open),'Changed source or copy cannot open stale action');await s.context.close();
  }
  {
   const s=await scenario();s.state.kind='help';await s.show();await s.box.locator('.sa-invitation-primary').click();await s.panel.locator('.sa-dialog[open]').waitFor();
   check(s.state.metrics.some(x=>x.event==='invitation_opened'),'Fresh help action opens and measures once');await s.context.close();
  }
  {
   const s=await scenario();await s.show();await s.box.locator('.sa-invitation-primary').click();await s.page.waitForURL('https://registration.example.invalid/course');
   check(s.state.requests.at(-1).id==='runtime-tip','Registration icon navigates only after fresh pinned validation');await s.context.close();
  }
  {
   const s=await scenario();s.state.ttl=8;await s.show();await s.box.locator('.sa-invitation-primary').focus();await s.advance(9000);
   check(!await s.box.isVisible(),'Source expiry hides even a focused invitation');await s.context.close();
  }
  {
   const s=await scenario();await s.show();await s.page.evaluate(()=>history.pushState({},'',location.pathname+'?preview=true'));await s.advance(2000);
   check(!await s.box.isVisible(),'Changed or excluded route hides invitation');await s.context.close();
  }
  {
   const s=await scenario();await s.show();const other=await s.context.newPage();
   await other.clock.install({time:new Date('2026-12-11T11:02:00Z')});await other.clock.pauseAt(new Date('2026-12-11T11:02:01Z'));
   await other.goto(fixture.pages.nb.url,{waitUntil:'networkidle'});
   for(let i=0;i<65;i++){await other.clock.runFor(1000);await new Promise(r=>setTimeout(r,15));}
   check(!await other.locator('.sa-invitation').isVisible(),'New same-origin tab inherits already-used invitation quota');
   check(await other.evaluate(key=>JSON.parse(localStorage.getItem(key)).shown.length===1,HISTORY),'Tabs share one persisted display record');await s.context.close();
  }
  {
   const s=await scenario();s.state.enabled=false;await s.advance(65000);check(!await s.box.isVisible(),'Disabled pilot overrides loaded frontend');await s.context.close();
  }
  {
   const s=await scenario();let release;s.state.hold=new Promise(resolve=>release=resolve);
   await s.advance(46000);await s.page.evaluate(()=>{const input=document.createElement('input');input.setAttribute('aria-label','Active field');document.body.append(input);input.focus();});
   release();await s.advance(2000);check(!await s.box.isVisible(),'Late selection cannot interrupt a newly focused field');
   check(await s.page.evaluate(key=>JSON.parse(localStorage.getItem(key))?.shown.length===0,HISTORY),'Discarded late result does not consume quota');await s.context.close();
  }
  {
   const s=await scenario();await s.show();await s.page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pagehide',{persisted:true})));
   check(!await s.box.isVisible(),'Pagehide removes active invitation');await s.page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true})));await s.advance(65000);
   check(!await s.box.isVisible(),'Simulated bfcache resume retains invitation quota');await s.context.close();
  }
  assert.deepEqual(errors,[]);await fs.writeFile(out+'/runtime.json',JSON.stringify({passed:true,checks,audits,pageErrors:errors},null,2)+'\n');
  console.log(JSON.stringify({passed:true,checks:checks.length,audits:audits.length,pageErrors:errors}));
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
