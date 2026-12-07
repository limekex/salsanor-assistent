const {chromium}=require('playwright'),AxeBuilder=require('@axe-core/playwright').default;
const assert=require('node:assert/strict'),fs=require('node:fs/promises');
(async()=>{
 const base='http://127.0.0.1:9418',out='verification/course-levels';
 const state=JSON.parse(await fs.readFile('/tmp/sa-course-levels-state.json','utf8'));
 const account=JSON.parse(await fs.readFile('/tmp/sa-phase-b-account.json','utf8'));
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const checks=[],audits=[],errors=[];
 try{
  await fs.mkdir(out,{recursive:true});const context=await browser.newContext({viewport:{width:1280,height:900}}),page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
  await page.route(url=>!url.href.startsWith(base+'/'),route=>route.abort());
  await page.goto(base+'/wp-login.php',{waitUntil:'domcontentloaded'});await page.waitForFunction(()=>document.activeElement?.id==='user_login');
  await page.locator('#user_login').fill(account.user);await page.locator('#user_pass').fill(account.password);await page.locator('#wp-submit').click();await page.waitForURL('**/wp-admin/**',{waitUntil:'domcontentloaded'});
  const admin=base+'/wp-admin/options-general.php?page=salsanor-assistent&tab=levels';await page.goto(admin,{waitUntil:'domcontentloaded'});
  assert.equal(await page.locator('[data-level-id]').count(),3);const level=page.locator(`[data-level-id="${state.levels.beginner}"]`);
  assert.equal(await level.locator('.sa-level-variants').first().locator('li').count(),2);
  const field=(lang,key='description')=>page.locator(`#sa-level-${state.levels.beginner}-${lang}-${key}`);
  const copy={nb:'For deg som vil lære salsa fra starten.',en:'Learn salsa from the beginning.',es:'Aprende salsa desde el principio.'};
  for(const [lang,text]of Object.entries(copy))await field(lang).fill(text);
  await field('nb','expectations').fill('Ingen danseerfaring er nødvendig. Vi øver på grunntrinn og rytme.');
  await field('nb').focus();await page.keyboard.press('Tab');assert.equal(await field('nb','expectations').evaluate(e=>e===document.activeElement),true);
  const save=()=>Promise.all([page.waitForNavigation({waitUntil:'domcontentloaded'}),page.locator('#submit').click()]);await save();
  for(const [lang,text]of Object.entries(copy))assert.equal(await field(lang).inputValue(),text);
  checks.push('Real admin save/reload on three languages and keyboard field order');
  for(const width of [1280,390]){
   await page.setViewportSize({width,height:900});const audit=await new AxeBuilder({page}).include('.sa-settings').analyze();assert.deepEqual(audit.violations,[]);audits.push({view:'settings',width,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});
   assert.ok(await level.evaluate(e=>e.getBoundingClientRect().right<=innerWidth+1));await level.screenshot({path:`${out}/settings-${width}.png`});
  }
  const guest=await browser.newContext({viewport:{width:390,height:844}}),publicPage=await guest.newPage();publicPage.setDefaultTimeout(10000);publicPage.on('pageerror',e=>errors.push(e.message));
  await publicPage.route(url=>!url.href.startsWith(base+'/'),route=>route.abort());
  const courseUrl=base+`/?page_id=${state.pages.nb}&rnl_period=11&rnl_course=101`;
  await publicPage.goto(courseUrl,{waitUntil:'domcontentloaded'});await publicPage.locator('.sa-launcher').click();
  const menu=publicPage.locator('[data-page-actions]');
  try {await menu.getByRole('button',{name:'Om nivået',exact:true}).click();} catch(error) {
   console.error(JSON.stringify({url:publicPage.url(),hidden:await publicPage.evaluate(()=>document.hidden),text:await publicPage.locator('.sa-dialog').innerText(),errors}));throw error;
  }
  await publicPage.locator('.sa-context-facts').waitFor();assert.ok((await publicPage.locator('.sa-context-facts').innerText()).includes(copy.nb));
  assert.equal(await publicPage.locator('[data-faq-search]').isVisible(),false);
  assert.equal(await publicPage.locator('.sa-context-primary').textContent(),'Meld meg på nå');
  assert.equal(await publicPage.locator('.sa-context-facts').locator('dd').count(),2);
  assert.equal(await publicPage.locator('[data-faq-results] h3').evaluate(e=>e===document.activeElement),true);
  for(const width of [390,1280]){
   await publicPage.setViewportSize({width,height:900});const audit=await new AxeBuilder({page:publicPage}).include('.sa-dialog').analyze();assert.deepEqual(audit.violations,[]);audits.push({view:'answer',width,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});
   await publicPage.locator('.sa-dialog').screenshot({path:`${out}/answer-${width}.png`});
  }
  checks.push('Guest About the level displays saved description/expectations, primary CTA and focused answer without search');
  for(const [lang,text]of Object.entries(copy)){
   const response=await publicPage.request.post(base+'/?rest_route=/salsanor-assistent/v1/context/help',{data:{url:base+`/?page_id=${state.pages[lang]}&rnl_period=11&rnl_course=101`,lang,intent:'level'}});
   assert.equal(response.status(),200);assert.equal((await response.json()).facts[0].value,text);assert.match(response.headers()['cache-control'],/no-store/);
  }checks.push('Actual anonymous REST chooses the saved language and no-store headers');
  await page.setViewportSize({width:1280,height:900});for(const lang of ['nb','en','es']){await field(lang).fill('');await field(lang,'expectations').fill('');}await save();
  await publicPage.locator('[data-close]').click();await publicPage.locator('.sa-launcher').click();await menu.getByRole('button',{name:'Om nivået',exact:true}).click();
  await publicPage.getByText('Du trenger ingen danseerfaring.',{exact:true}).waitFor();assert.ok((await publicPage.locator('.sa-context-facts').innerText()).includes('For deg som vil lære grunnleggende trinn.'));
  checks.push('Clearing overrides restores current RegiNor descriptions after reopen');
  assert.deepEqual(errors,[]);await fs.writeFile(`${out}/browser.json`,JSON.stringify({passed:true,checks,audits,errors},null,2));console.log(JSON.stringify({passed:true,checks,audits:audits.length}));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1);});
