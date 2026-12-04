const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises');
const base=process.env.SALSA_PHASE_B_SITE||'http://127.0.0.1:9418';
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});const checks=[],errors=[];
 try{
  const page=await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
  const clock=Math.floor(Date.now()/1000),original={enabled:true,figure:'Conga',season:'christmas',now:clock,expires_at:clock+3,size_desktop:100,size_mobile:100};
  let data=original,mode='fresh',held;const methods=[];
  await page.route(u=>(u.searchParams.get('rest_route')||u.pathname).endsWith('/appearance'),async route=>{
   methods.push(route.request().method());
   if(mode==='hold'){held=route;return}
   if(mode==='offline')return route.fulfill({status:503,json:{error:'unavailable'}});
   // Simulate an intermediary that keeps serving an old GET representation.
   return route.fulfill({json:route.request().method()==='GET'?original:data});
  });
  await page.clock.install({time:new Date(clock*1000)});await page.goto(base);
  const figure=page.locator('[data-figure]'),prop=page.locator('[data-mascot-prop]');
  await page.waitForFunction(()=>document.querySelector('[data-figure]').dataset.season==='christmas');
  assert.ok(methods.every(m=>m==='POST'));checks.push('Live appearance uses POST instead of cached GET');
  mode='hold';await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow')));await page.waitForFunction(()=>true);for(let i=0;!held&&i<30;i++)await new Promise(r=>setTimeout(r,30));assert.ok(held);
  await page.clock.fastForward(4000);assert.equal(await figure.getAttribute('data-season'),'');assert.equal(await prop.isVisible(),false);checks.push('Known accessory expires while the next network request is still pending');
  mode='offline';await held.fulfill({json:original});await page.waitForTimeout(100);assert.equal(await figure.getAttribute('data-season'),'');checks.push('Delayed old response cannot reinstate the expired accessory');
  data={...original,season:'winter',now:clock+5,expires_at:clock+15};mode='fresh';await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow')));await page.waitForFunction(()=>document.querySelector('[data-figure]').dataset.season==='winter');checks.push('Fresh next season is accepted');
  await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pagehide')));mode='offline';await page.clock.fastForward(20000);await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow')));assert.equal(await figure.getAttribute('data-season'),'');checks.push('Returning from page cache/suspension clears the expired accessory before restart');
  mode='fresh';data={...data,season:'',expires_at:null,now:clock+25};await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow')));await page.waitForTimeout(100);
  await page.locator('.sa-launcher').press('Enter');data={...data,enabled:false};await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow')));await page.waitForFunction(()=>document.querySelector('#salsanor-assistent').hidden);assert.equal(await page.locator('.sa-dialog').evaluate(n=>n.open),false);checks.push('Global disable hides a previously cached assistant and closes its panel');
  await page.close();
  const stale=await browser.newPage({reducedMotion:'reduce'});stale.setDefaultTimeout(10000);stale.on('pageerror',e=>errors.push(e.message));
  await stale.route(base+'/',async route=>{
   const res=await route.fetch();let html=await res.text();html=html.replace(/data-season-expires-at="[^"]*"/,'data-season-expires-at="'+(Math.floor(Date.now()/1000)-60)+'"').replace(/data-season="[^"]*"/,'data-season="christmas"');await route.fulfill({response:res,body:html});
  });
  await stale.route(u=>(u.searchParams.get('rest_route')||u.pathname).endsWith('/appearance'),r=>r.fulfill({status:503,json:{error:'offline'}}));
  await stale.goto(base);await stale.waitForFunction(()=>document.querySelector('[data-figure]').dataset.season==='');assert.equal(await stale.locator('[data-mascot-prop]').isVisible(),false);checks.push('Expired season in cached HTML is removed even if first API request fails');await stale.close();
  assert.deepEqual(errors,[]);await fs.writeFile('verification/phase-c/cache-browser-tests.json',JSON.stringify({passed:true,checks,pageErrors:errors},null,2)+'\n');console.log(JSON.stringify({passed:true,checks:checks.length,pageErrors:errors}));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
