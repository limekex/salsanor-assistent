// Actual plugin UI; PHP adapter contract samples. No production requests.
const {chromium}=require('playwright'),AxeBuilder=require('@axe-core/playwright').default;
const fs=require('node:fs/promises'),assert=require('node:assert/strict');
const base='http://127.0.0.1:9418',out='verification/context-help';
const routeName=url=>new URL(url).searchParams.get('rest_route')||new URL(url).pathname;
(async()=>{
 const samples=JSON.parse(await fs.readFile(out+'/samples.json','utf8'));
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const checks=[],audits=[],errors=[];
 try{
  for(const lang of ['nb','en','es']) {
   const context=await browser.newContext({viewport:{width:320,height:750},reducedMotion:'reduce'});const page=await context.newPage();page.setDefaultTimeout(12000);page.on('pageerror',e=>errors.push(e.message));
   let type='course',intentCalls=[],askCalls=[],courseCalls=[],eventCalls=[],hold,failed=false;
   const result=intent=>structuredClone(samples[lang][type+(intent==='overview'?'':'Details')]||samples[lang][type]);
   await page.route('**/*',async route=>{
    const req=route.request(),path=routeName(req.url());
    if(new URL(req.url()).origin!==base)return route.abort();
    if(path.endsWith('/context/help')){
     const body=req.postDataJSON();intentCalls.push(body);
     if(hold){hold.route=route;hold.data=result(body.intent);return;}
     if(failed)return route.fulfill({status:503,json:{error:'source'}});
     return route.fulfill({json:result(body.intent)});
    }
    if(path.endsWith('/context'))return route.fulfill({json:samples[lang][type].context});
    if(path.endsWith('/ask')){const body=req.postDataJSON();askCalls.push(body);return route.fulfill({json:body.context_url?samples[lang].courseDetails:{type:'choices',choices:[]}});}
    if(/\/faqs\/\d+$/.test(path))return route.fulfill({json:{answer:{id:123,title:'Public FAQ answer',html:'<p>The specific editorial answer.</p>',url:base+'/faq/'}}});
    if(path.endsWith('/courses')){courseCalls.push(new URL(req.url()));return route.fulfill({json:{items:[],total:0,filters:{period:[],level:[],style:[]},now:1,expires_at:61}});}
    if(path.endsWith('/events')){eventCalls.push(new URL(req.url()));return route.fulfill({json:{items:[],categories:[],more:false}});}
    if(path.endsWith('/rhythms'))return route.fulfill({json:{machines:[{id:'salsa',title:'Salsa',instruments:[{id:'clave',title:'Clave',programs:[{key:'0123456789abcdef',title:'Son clave'}]}]}]}});
    return route.continue();
   });
   await page.clock.install();
   await page.goto(base+'/?sa_lang='+lang,{waitUntil:'domcontentloaded'});
   await page.waitForFunction(()=>document.querySelector('.sa-launcher').tagName==='BUTTON');
   await page.evaluate(()=>history.replaceState({},'','/?utm_source=do-not-send'));
   const root=page.locator('#salsanor-assistent'),menu=root.locator('[data-page-actions]'),toggle=root.locator('[data-page-toggle]');
   assert.equal(intentCalls.length,0);assert.equal(await root.locator('.sa-dialog').isVisible(),false);
   await root.locator('.sa-launcher').press('Enter');await menu.locator('button').nth(2).waitFor();
   assert.equal(intentCalls[0].url,base+'/');assert.equal(await root.locator('nav a').count(),6);
   const ui=JSON.parse(await root.getAttribute('data-strings'));
   assert.equal(await toggle.getAttribute('aria-label'),ui.contextAll);assert.equal(await toggle.getAttribute('title'),ui.contextAll);
   assert.equal((await toggle.textContent()).trim(),'');assert.equal(await toggle.locator('svg').getAttribute('aria-hidden'),'true');
   const iconBox=await toggle.boundingBox();assert.ok(iconBox.width>=44&&iconBox.height>=44,'Search icon retains 44px target');
   assert.equal(await menu.locator('button').evaluateAll(nodes=>nodes.some(n=>n===document.activeElement)),false,'Async shortcuts do not take focus');
   assert.equal(await root.locator('[data-mascot-still]').isVisible(),true);
   assert.equal(await root.locator('[data-ask]').isVisible(),false,'Context home hides search');
   assert.equal(await root.locator('[data-general-caption]').isVisible(),true);
   const band=await root.locator('[data-page-scope]').boundingBox(),header=await root.locator('.sa-header').boundingBox();
   assert.ok(Math.abs(band.width-header.width)<2&&Math.abs(band.y-header.y-header.height)<2,'Full width context directly below header');
   for(const width of [320,1024]){
    await page.setViewportSize({width,height:750});
    const audit=await new AxeBuilder({page}).include('#salsanor-assistent').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();audits.push({lang,width,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});assert.deepEqual(audit.violations.map(x=>x.id),[]);
    const size=await root.locator('.sa-body').evaluate(n=>({width:n.clientWidth,scroll:n.scrollWidth}));assert.ok(size.scroll<=size.width+1);
   }
   await page.setViewportSize({width:320,height:750});await page.clock.runFor(50);await page.screenshot({path:out+'/course-'+lang+'.png'});
   hold={};await menu.locator('button').first().focus();await page.keyboard.press('Enter');
   await root.locator('[data-context-status].sa-loading-inline').waitFor({state:'attached'});
   assert.equal(await menu.locator('.sa-button-loading').isVisible(),true,'Wait stays in the selected context button');
   assert.equal(await root.locator('[data-context-status]').evaluate(n=>!!n.closest('[hidden]')),false,'Loading live region remains available with hidden search');
   for(let i=0;i<30&&!hold.route;i++)await page.waitForTimeout(50);assert.ok(hold.route);
   await hold.route.fulfill({json:hold.data});hold=null;await root.locator('.sa-context-facts').waitFor();
   assert.match(await root.locator('[data-faq-results]').innerText(),/Testhallen/);assert.equal(await root.locator('[data-faq-results] a').first().getAttribute('href'),'https://www.letsreg.com/no/register/synthetic');
   assert.equal(intentCalls.at(-1).intent,'details');
   assert.equal(await root.locator('[data-faq-search]').isVisible(),false);
   assert.equal(await root.locator('[data-view="faq"] > .sa-links').isVisible(),false);
   assert.equal(await root.locator('[data-faq-results] h3').textContent(),'Salsa Intro · Nybegynner');
   assert.equal(await root.locator('[data-faq-results] h3').evaluate(n=>n===document.activeElement),true);
   assert.equal(await root.locator('.sa-context-facts small').count(),1);
   assert.equal(await root.locator('.sa-context-primary').isVisible(),true);
   for(const width of [320,1024]){
    await page.setViewportSize({width,height:750});await page.clock.runFor(50);
    const audit=await new AxeBuilder({page}).include('#salsanor-assistent').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();audits.push({lang,width,view:'answer',violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});assert.deepEqual(audit.violations.map(x=>x.id),[]);
    const size=await root.locator('.sa-body').evaluate(n=>({width:n.clientWidth,scroll:n.scrollWidth}));assert.ok(size.scroll<=size.width+1);
    await page.screenshot({path:out+'/answer-'+lang+'-'+width+'.png'});
   }
   await root.locator('[data-search-again]').click();
   assert.equal(await root.locator('[data-faq-search] textarea').evaluate(n=>n===document.activeElement),true);
   await page.setViewportSize({width:390,height:350});await page.clock.runFor(100);
   await page.waitForFunction(()=>{const r=document.querySelector('[data-faq-search] textarea').getBoundingClientRect();return r.x>=0&&r.right<=innerWidth+1&&r.y>=0&&r.bottom<=innerHeight;});
   const field=await root.locator('[data-faq-search] textarea').boundingBox();
   assert.ok(field.x>=0&&field.x+field.width<=391&&field.y>=0&&field.y+field.height<=350,'Focused search remains inside a short keyboard-sized viewport: '+JSON.stringify(field));
   await page.setViewportSize({width:320,height:750});await page.clock.runFor(50);
   await root.locator('[data-faq-search] textarea').fill('When does this course start?');await root.locator('[data-faq-search] button').click();await root.locator('.sa-context-facts').waitFor();assert.equal(askCalls.at(-1).context_url,base+'/');
   await toggle.click();assert.equal(await toggle.getAttribute('aria-pressed'),null,'Scope action must not announce a contradictory pressed state');assert.equal(await root.locator('.sa-context-facts').count(),0);
   assert.equal(await toggle.getAttribute('aria-label'),ui.contextUsePage);assert.equal(await toggle.getAttribute('title'),ui.contextUsePage);
   await root.locator('[data-faq-search] textarea').fill('Bachata');await root.locator('[data-faq-search] button').click();await page.waitForFunction(()=>!document.querySelector('.sa-loading'));assert.equal('context_url' in askCalls.at(-1),false);
   await root.locator('[data-close]').click();assert.equal(await root.locator('.sa-launcher').evaluate(n=>n===document.activeElement),true);
   await root.locator('.sa-launcher').press('Enter');assert.equal(await toggle.getAttribute('aria-label'),ui.contextUsePage);assert.equal(await root.locator('[data-ask]').isVisible(),true);await root.locator('[data-close]').click();
   checks.push('Compact shortcuts, no auto-open/focus, still figure, keyboard, scoped question and general search '+lang);
   for(type of ['course','courses','event','article','faq','membership','home','unknown']){
    await page.evaluate(type=>{history.replaceState({},'','/'+type+'/');dispatchEvent(new PopStateEvent('popstate'));},type);
    await root.locator('.sa-launcher').click();
    if(type!=='unknown') {await menu.locator('button').first().waitFor().catch(async e=>{console.error({lang,type,calls:intentCalls.slice(-3),status:await root.locator('[data-ask-status]').textContent()});throw e;});assert.ok(await menu.locator('button').count()<=3);}
    else {await page.waitForTimeout(100);assert.equal(await menu.isVisible(),false);}
    const band=root.locator('[data-page-scope]');
    if(type!=='unknown') {
     assert.equal(await root.locator('[data-page-caption]').textContent(),samples[lang][type].subject,'Current subject for '+type);
     for(const width of [320,1280]) {
      await page.setViewportSize({width,height:750});await page.clock.runFor(100);
      await page.waitForFunction(()=>{const h=document.querySelector('.sa-header').getBoundingClientRect(),s=document.querySelector('[data-page-scope]').getBoundingClientRect();return Math.abs(h.x-s.x)<2&&Math.abs(h.width-s.width)<2&&Math.abs(h.bottom-s.y)<2;});
      assert.equal(await band.isVisible(),true,'Full-width caption below header: '+type+' '+width+' '+lang);
     }
     await page.setViewportSize({width:320,height:750});await page.clock.runFor(100);
    } else assert.equal(await band.isVisible(),false,'Unknown context has no misleading caption');
    if(type==='courses'){
     await root.locator('[data-filters]').evaluate(f=>{f.elements.q.value='Old search';f.elements.weekday.value='1';f.elements.show_ongoing.checked=true;f.elements.style.add(new Option('Old style','old'));f.elements.style.value='old';});
     await menu.locator('button').first().click();assert.equal(await root.locator('[name="level"]').evaluate(n=>n===document.activeElement),true,await page.evaluate(()=>document.activeElement.outerHTML));
     await page.waitForFunction(()=>!document.querySelector('.sa-loading'));
     for(const key of ['weekday','style','show_ongoing'])assert.equal(courseCalls.at(-1).searchParams.has(key),false,'Context course action clears '+key);
     assert.equal(await root.locator('[data-filters] [name="q"]').inputValue(),'');
    }
    if(type==='home'){
     await root.locator('[data-events-filter]').evaluate(f=>{f.elements.window.value='custom';f.elements.from.value='2020-01-01';f.elements.through.value='2020-01-02';f.elements.category.add(new Option('Old category','123'));f.elements.category.value='123';});
     await menu.locator('button').last().click();await page.waitForFunction(()=>!document.querySelector('.sa-loading'));
     assert.equal(eventCalls.at(-1).searchParams.get('window'),'next30');assert.equal(eventCalls.at(-1).searchParams.has('category'),false);assert.equal(eventCalls.at(-1).searchParams.has('from'),false);
    }
    if(type==='article') {
     await menu.locator('button').first().click();await root.getByRole('heading',{name:'Public FAQ answer'}).waitFor();
     assert.equal(await root.locator('[data-faq-search]').isVisible(),false,'Editorial FAQ answers also prioritize reading');
     await root.locator('[data-back]').click();await menu.locator('button').last().waitFor();
     await menu.locator('button').last().click();await root.locator('[data-beat-form]').waitFor();assert.equal(await root.locator('[name="instrument"]').inputValue(),'clave');assert.equal(await root.locator('[data-beat-player] iframe').count(),0);
    }
    await root.locator('[data-close]').click();
   }
   checks.push('All page types have full-width subject below header on mobile/desktop; exact editorial rhythm without autoplay '+lang);
   type='course';await page.evaluate(()=>{history.replaceState({},'','/fresh-course/');dispatchEvent(new PopStateEvent('popstate'));});
   await root.locator('.sa-launcher').click();await menu.locator('button').nth(2).waitFor();
   await menu.locator('button').first().click();await root.locator('.sa-context-facts').waitFor();
   await page.clock.runFor(61000);assert.equal(await root.locator('.sa-context-facts').count(),0);assert.equal(await root.locator('[data-faq-results] a').count(),0);
   assert.equal(await root.locator('[data-page-scope]').isVisible(),false,'Expired answer also clears its shared subject');
   assert.equal(await root.locator('[data-search-again]').isVisible(),true,'Expired answer keeps a route to fresh help');
   await root.locator('[data-back]').click();await menu.locator('button').nth(2).waitFor();await menu.locator('button').first().click();await root.locator('.sa-context-facts').waitFor();
   await page.evaluate(()=>dispatchEvent(new PageTransitionEvent('pagehide',{persisted:true})));assert.equal(await root.locator('.sa-context-facts').count(),0);
   await page.evaluate(()=>dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true})));assert.equal(await root.locator('[data-faq-results] a').count(),0);
   await root.locator('[data-close]').click();await page.clock.resume();checks.push('Expired facts and bfcache never keep an old registration link '+lang);

   type='course';await page.evaluate(()=>{const original=fetch;window.fetch=(url,options)=>original(url,{...options,signal:undefined});history.replaceState({},'','/course/');});hold={};
   await root.locator('.sa-launcher').click();for(let i=0;i<30&&!hold.route;i++)await page.waitForTimeout(50);assert.ok(hold.route,JSON.stringify({lang,calls:intentCalls.slice(-3),open:await root.locator('.sa-dialog').isVisible()}));
   const old=hold;hold=null;type='event';await page.evaluate(()=>{history.replaceState({},'','/event/');dispatchEvent(new PopStateEvent('popstate'));});await menu.locator('button').nth(2).waitFor();
   await old.route.fulfill({json:old.data});await page.waitForTimeout(100);assert.equal(await menu.getByText(/About the level|Om nivået|Sobre el nivel/).count(),0);
   failed=true;await menu.locator('button').first().focus();await page.keyboard.press('Enter');
   await root.locator('[data-context-status]').filter({hasText:/unavailable|utilgjengelig|disponible/}).waitFor();
   assert.equal(await root.locator('[data-context-status]').evaluate(n=>n===document.activeElement),true,'Failed contextual action retains keyboard focus in the dialog');
   await root.locator('[data-close]').click();await root.locator('.sa-launcher').click();await root.locator('[data-ask-status]').filter({hasText:/unavailable|utilgjengelig|disponible/}).waitFor();assert.equal(await root.locator('nav a').count(),6);
   assert.equal(await root.locator('.is-loading').count(),0);checks.push('Stale route response rejected and source error retains general help '+lang);
   await context.close();
  }
  assert.deepEqual(errors,[]);const report={passed:true,checks,audits,pageErrors:errors};await fs.writeFile(out+'/browser.json',JSON.stringify(report,null,2)+'\n');console.log(JSON.stringify({passed:true,checks:checks.length,audits:audits.length,pageErrors:errors}));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
