// Regression review: production modules, isolated markup, controlled clock/network.
const {chromium}=require('playwright'),fs=require('node:fs/promises'),path=require('node:path'),{execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..'),base='http://127.0.0.1:9419';
const baseline=process.env.REVIEW_BASELINE;
if(baseline&&!/^[a-f0-9]{7,40}$/.test(baseline))throw Error('REVIEW_BASELINE must be a commit SHA');
const policy={delay_seconds:45,max_per_session:1,cooldown_hours:24,max_per_week:2,repeat_days:30,dismiss_days:7,display_seconds:20};
const html=`<!doctype html><html lang="nb"><title>Invitation review</title><link rel="stylesheet" href="/assets/panel.css"><body>
<main><h1>Invitation review</h1></main><div class="sa" id="panel" lang="nb" data-invitations-url="/invitations" data-corner="bottom-right">
<button class="sa-launcher" type="button">Hjelp</button><dialog class="sa-dialog" aria-label="Hjelp"><div data-view="home"></div><button data-close>Lukk</button></dialog></div>
<script type="module">import {connectPreferences} from '/assets/invitation-history.js';import {connectInvitations} from '/assets/invitations.js';
const panel=document.querySelector('#panel'),dialog=panel.querySelector('dialog');window.preferences=connectPreferences(panel);panel.salsanorContext={request:()=>({url:location.href,lang:'nb'})};
function open(){dialog.showModal();panel.dispatchEvent(new CustomEvent('panel_opened'));}panel.querySelector('.sa-launcher').onclick=open;panel.querySelector('[data-close]').onclick=()=>dialog.close();
connectInvitations(panel,{open,preferences});window.ready=true;</script></body></html>`;
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true}),checks=[],errors=[];
 const check=(passed,name)=>checks.push({name,passed:!!passed});
 async function scenario(){
  const context=await browser.newContext(),page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
  const state={hold:null,requests:0,valid:true};
  await page.clock.install({time:new Date('2026-12-11T11:00:00Z')});await page.clock.pauseAt(new Date('2026-12-11T11:00:01Z'));
  await page.route(base+'/**',async route=>{
   const url=new URL(route.request().url());
   if(url.pathname==='/')return route.fulfill({contentType:'text/html',body:html});
   if(url.pathname==='/invitations'){state.requests++;if(state.hold)await state.hold;return route.fulfill({json:{schema:1,now:1000,expires_at:1060,enabled:true,policy,invitation:state.valid?{id:'review-tip',revision:'a'.repeat(64),type:'help',lang:'nb',text:'Et tips',action:{kind:'help',label:'Vis hjelp'}}:null}}).catch(()=>{});}
   if(url.pathname.startsWith('/assets/')&&/\.(js|css)$/.test(url.pathname))return route.fulfill({contentType:url.pathname.endsWith('.css')?'text/css':'text/javascript',body:baseline?execFileSync('git',['show',baseline+':'+url.pathname.slice(1)],{cwd:root}):await fs.readFile(path.join(root,url.pathname))});
   return route.fulfill({status:404,body:''});
  });
  await page.goto(base+'/',{waitUntil:'networkidle'});await page.waitForFunction(()=>window.ready);
  const advance=async ms=>{for(let left=ms;left>0;left-=1000){await page.clock.runFor(Math.min(1000,left));await new Promise(r=>setTimeout(r,10));}};
  const box=page.locator('.sa-invitation');return {context,page,state,advance,box,show:async()=>{await advance(46000);await box.waitFor({state:'visible'});}};
 }
 try {
  {
   const s=await scenario();await s.show();
   check(await s.page.locator('#panel > [role="status"]').evaluate(n=>n.textContent==='Et tips'&&n.getBoundingClientRect().width<=1&&getComputedStyle(n).clipPath!=='none'),'Screen-reader announcement does not add a visible row in a theme without WordPress helper CSS');
   await s.page.clock.setSystemTime(new Date(await s.page.evaluate(()=>Date.now()+300000)));await s.advance(1000);
   check(!await s.box.isVisible(),'Wall-clock expiry removes a tip when the monotonic clock did not advance during sleep');await s.context.close();
  }
  {
   const s=await scenario();await s.advance(44000);let release;s.state.hold=new Promise(r=>release=r);await s.advance(2000);
   await s.page.clock.setSystemTime(new Date(await s.page.evaluate(()=>Date.now()+300000)));release();await new Promise(r=>setTimeout(r,100));await s.advance(1000);
   check(!await s.box.isVisible(),'A selection spanning sleep cannot become a fresh display');
   check(await s.page.evaluate(()=>!JSON.parse(localStorage.getItem('salsanor.invitation-history.v1'))?.shown.length),'Discarded selection consumes no visit quota');await s.context.close();
  }
  {
   const s=await scenario();await s.page.locator('.sa-launcher').click();await s.page.getByRole('button',{name:'Slå av tips',exact:true}).click();
   check(await s.page.locator('dialog').evaluate(n=>[...n.querySelectorAll('[role="status"]')].some(n=>n.textContent==='Tips er slått av.')),'Preference confirmation stays inside the active dialog accessibility tree');await s.context.close();
  }
  {
   const s=await scenario();const result=await s.page.evaluate(()=>{
    const original=Storage.prototype.setItem;Storage.prototype.setItem=function(){};
    const saved=window.preferences.set('motionPaused',true);Storage.prototype.setItem=original;
    return {saved,paused:window.preferences.current().motionPaused};
   });check(!result.saved&&result.paused,'A silent storage failure keeps the preference locally without claiming persistence');await s.context.close();
  }
  {
   const s=await scenario();await s.show();await s.box.locator('button').first().focus();
   const result=await s.page.evaluate(async()=>{let launcherFocus=0;document.querySelector('.sa-launcher').addEventListener('focus',()=>launcherFocus++);Object.defineProperty(document,'hidden',{configurable:true,value:true});document.dispatchEvent(new Event('visibilitychange'));await Promise.resolve();return launcherFocus;});
   check(result===0,'Hiding a background tab does not programmatically move focus');await s.context.close();
  }
  {
   const s=await scenario();await s.show();await s.box.locator('button').first().focus();let release;s.state.hold=new Promise(r=>release=r);
   const before=s.state.requests;await s.page.keyboard.press('Enter');await new Promise(r=>setTimeout(r,100));
   check(await s.box.locator('button').first().evaluate(n=>n===document.activeElement),'Pending action retains keyboard focus while validating');
   await s.page.keyboard.press('Enter');await new Promise(r=>setTimeout(r,100));check(s.state.requests===before+1,'Repeated keyboard activation sends only one validation request');
   s.state.valid=false;release();await s.box.waitFor({state:'hidden'});
   check(await s.page.locator('.sa-launcher').evaluate(n=>n===document.activeElement),'Rejected keyboard action restores focus after removing the bubble');await s.context.close();
  }
  check(errors.length===0,'No JavaScript exceptions');
  const report={passed:checks.every(x=>x.passed),revision:baseline||'working-tree',checks,pageErrors:errors};await fs.mkdir(path.join(root,'verification/invitations'),{recursive:true});await fs.writeFile(path.join(root,'verification/invitations/'+(baseline?'review-before':'review')+'.json'),JSON.stringify(report,null,2)+'\n');console.log(JSON.stringify(report));if(!report.passed)process.exitCode=1;
 } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
