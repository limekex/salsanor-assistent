const {chromium}=require('playwright'),AxeBuilder=require('@axe-core/playwright').default,assert=require('node:assert/strict'),fs=require('node:fs/promises'),{execFileSync}=require('node:child_process');
const origin='http://127.0.0.1:9418',out='verification/0.7.0';
const php=code=>execFileSync('php',['-r','require "/tmp/salsanor-phase-b-wp/wp-load.php";'+code],{encoding:'utf8'});
(async()=>{
 await fs.mkdir(out,{recursive:true});
 const previous=php('echo !empty(SalsaNor\\Assistant\\options()["search_statistics"])?"1":"0";').trim();
 php('$s=SalsaNor\\Assistant\\options();$s["search_statistics"]=true;update_option(SalsaNor\\Assistant\\OPTION,$s);');
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});const errors=[],checks=[],audits=[];
 const audit=async(page,name)=>{const r=await new AxeBuilder({page}).include('#salsanor-assistent').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();audits.push({name,violations:r.violations,incomplete:r.incomplete.map(x=>({id:x.id,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}))});assert.deepEqual(r.violations.map(x=>({id:x.id,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary}))})),[],name);};
 try{
  for(const lang of ['nb','en','es']){
   const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'});const page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
   await page.addInitScript(()=>{const vp=new EventTarget();Object.assign(vp,{width:390,height:844,offsetTop:0,offsetLeft:0,scale:1});Object.defineProperty(window,'visualViewport',{configurable:true,value:vp});});
   await page.goto(origin+'/?sa_lang='+lang);const root=page.locator('#salsanor-assistent'),dialog=root.locator('.sa-dialog');await root.locator('.sa-launcher').press('Enter');
   await root.locator('[data-ask]').waitFor();assert.equal(await root.getAttribute('lang'),lang);assert.ok(await root.locator('[data-shortcuts-open]').isVisible(),'Shortcut available without menu');
   await root.locator('[data-shortcuts-open]').click();await page.waitForFunction(()=>document.querySelector('.sa-dialog').open&&document.querySelector('[data-shortcuts-status]').textContent.length>0);assert.ok(await dialog.isVisible());assert.ok((await root.locator('[data-shortcuts-status]').textContent()).length>10);
   const search=root.locator('[name="question"]'),send=root.locator('[data-ask] button[type="submit"]');assert.equal(await search.getAttribute('rows'),'2');assert.ok(await send.getAttribute('aria-label'));assert.equal(await root.locator('[name="contribute"]').count(),0);
   await search.focus();await page.keyboard.press('Tab');assert.ok(await send.evaluate(n=>n===document.activeElement));
   const note=root.locator('[data-orchestra-open]');assert.equal(await note.evaluate(n=>n.parentElement.className),'sa-panel');
   await audit(page,lang+' home');
   await page.screenshot({path:out+'/home-'+lang+'.png'});
   await search.focus();
   for(const v of [{width:390,height:380,offsetTop:120,offsetLeft:0},{width:320,height:260,offsetTop:75,offsetLeft:35}]){
    await page.evaluate(v=>{Object.assign(visualViewport,v);visualViewport.dispatchEvent(new Event('resize'));visualViewport.dispatchEvent(new Event('scroll'));},v);
    await page.waitForTimeout(100);
    const boxes=await root.evaluate(n=>{const box=n=>{const r=n.getBoundingClientRect();return{x:r.x,y:r.y,right:r.right,bottom:r.bottom}};return{bubble:box(n.querySelector('.sa-dialog .sa-panel')),figure:box(n.querySelector('.sa-dialog-figure')),input:box(n.querySelector('[name="question"]')),body:box(n.querySelector('.sa-body'))}});
    for(const b of [boxes.bubble,boxes.figure,boxes.input])assert.ok(b.x>=v.offsetLeft-1&&b.y>=v.offsetTop-1&&b.right<=v.offsetLeft+v.width+1&&b.bottom<=v.offsetTop+v.height+1,JSON.stringify({lang,v,boxes}));
    assert.ok(boxes.input.y>=boxes.body.y-1&&boxes.input.bottom<=boxes.body.bottom+1,'Focused input remains in the scroll area');
   }
   await audit(page,lang+' keyboard');await page.screenshot({path:out+'/keyboard-'+lang+'.png'});
   await page.evaluate(()=>{Object.assign(visualViewport,{height:844,width:390,offsetTop:0,offsetLeft:0});visualViewport.dispatchEvent(new Event('resize'))});await search.blur();
   const calls=[];page.on('request',r=>{if((new URL(r.url()).searchParams.get('rest_route')||new URL(r.url()).pathname).endsWith('/ask'))calls.push(r.postDataJSON())});
   await search.fill('zxqvv');await send.click();await page.waitForFunction(()=>document.querySelector('#salsanor-assistent').dataset.active==='faq');assert.equal(calls.at(-1).measure,true);
   await audit(page,lang+' no results');await root.locator('[data-back]').click();await search.fill('nybegynner');await send.click();await page.waitForFunction(()=>document.querySelector('#salsanor-assistent').dataset.active!=='home');assert.equal(calls.at(-1).measure,true);
   const nextCourses=JSON.parse(await fs.readFile(out+'/next-course-responses.json','utf8'))[lang];
   await page.route(u=>(u.searchParams.get('rest_route')||u.pathname).endsWith('/ask'),route=>route.fulfill({json:nextCourses}));
   await root.locator('[data-faq-search] textarea').fill({nb:'Når er neste nybegynnerkurs?',en:'When is the next beginner course?',es:'¿Cuándo es el próximo curso para principiantes?'}[lang]);
   await root.locator('[data-faq-search] button').click();const nextSentence=root.locator('[data-course-results] > p').first();await nextSentence.waitFor();
   assert.match(await nextSentence.innerText(),/2027/);assert.match(await nextSentence.innerText(),/Salsa/);
   assert.equal(await root.locator('[data-course-results] article').count(),2);await audit(page,lang+' next course');
   await page.screenshot({path:out+'/next-course-'+lang+'.png'});
   await page.keyboard.press('Escape');assert.ok(await root.locator('.sa-launcher').evaluate(n=>n===document.activeElement));await root.locator('.sa-launcher').press('Enter');
   await note.click();await page.locator('.sa-orchestra-play:not([disabled])').waitFor({timeout:20000});await audit(page,lang+' orchestra');await page.keyboard.press('Escape');assert.ok(await note.evaluate(n=>n===document.activeElement));
   await root.locator('[data-close]').click();
   for(const view of ['courses','membership','contact','faq','events','rhythm']){
    await root.locator('.sa-launcher').press('Enter');await root.locator('[data-go="'+view+'"]').first().click();await page.waitForTimeout(200);await audit(page,lang+' '+view);await page.keyboard.press('Escape');
   }
   checks.push(lang+': visible shortcuts without AppMenu, named two-line search, short privacy notice, no consent checkbox, note position, focus return, keyboard resize/pan');await context.close();
  }
  const account=JSON.parse(await fs.readFile('/tmp/sa-phase-b-account.json','utf8'));
  const adminContext=await browser.newContext(),admin=await adminContext.newPage();
  await admin.goto(origin+'/wp-login.php');await admin.waitForTimeout(300);await admin.locator('#user_login').fill(account.user);await admin.locator('#user_pass').fill(account.password);await admin.locator('#wp-submit').click();await admin.waitForURL('**/wp-admin/**');
  await admin.goto(origin+'/wp-admin/options-general.php?page=salsanor-assistent&tab=statistics');assert.ok(await admin.locator('table.widefat').isVisible());
  await admin.screenshot({path:out+'/statistics.png'});await admin.getByRole('button',{name:/Slett all søkestatistikk|Delete all search statistics/}).click();await admin.getByText(/Ingen søk ennå.|No searches yet./).waitFor();
  await adminContext.close();checks.push('Admin can review and delete local search statistics');
  assert.deepEqual(errors,[]);
 }finally{await browser.close();php('$s=SalsaNor\\Assistant\\options();$s["search_statistics"]='+ (previous==='1'?'true':'false')+';update_option(SalsaNor\\Assistant\\OPTION,$s);');await fs.writeFile(out+'/browser-tests.json',JSON.stringify({passed:checks.length===4&&audits.every(x=>!x.violations.length),checks,audits,pageErrors:errors},null,2)+'\n');}
 console.log(JSON.stringify({passed:true,checks:checks.length,axeAudits:audits.length,pageErrors:errors}));
})().catch(e=>{console.error(e);process.exitCode=1});
