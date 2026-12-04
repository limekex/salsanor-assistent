const {chromium}=require('playwright');
const AxeBuilder=require('@axe-core/playwright').default;
const assert=require('node:assert/strict'), fs=require('node:fs/promises');
const out='verification/0.7.1', origin='http://127.0.0.1:9418';
(async()=>{
 const responses=JSON.parse(await fs.readFile(out+'/course-responses.json','utf8'));
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const checks=[],audits=[],errors=[];
 try {
  for(const lang of ['nb','en','es'])for(const width of [390,1440]){
   const context=await browser.newContext({viewport:{width,height:900},reducedMotion:'reduce'});
   const page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
   const calls=[];
   await page.route(u=>(u.searchParams.get('rest_route')||u.pathname).endsWith('/courses'),route=>{
    const url=new URL(route.request().url());const checked=['1','true'].includes(url.searchParams.get('show_ongoing'));
    calls.push({checked,body:route.request().postDataJSON()});
    return route.fulfill({json:responses[lang][String(checked)]});
   });
   await page.goto(origin+'/?sa_lang='+lang);
   const root=page.locator('#salsanor-assistent'),cards=root.locator('[data-cards] article'),box=root.locator('[name="show_ongoing"]');
   await root.locator('.sa-launcher').press('Enter');await root.locator('nav [data-go="courses"]').click();await cards.first().waitFor();
   assert.equal(await box.isChecked(),false);assert.equal(calls.at(-1).checked,false);
   assert.ok(await cards.first().locator('a[href="https://example.org/register/120"]').isVisible(),'Upcoming series first');
   const labels={nb:'Vis kurs som går nå',en:'Show courses running now',es:'Mostrar cursos en marcha'};
   assert.equal(await root.getByRole('checkbox',{name:labels[lang],exact:true}).count(),1);
   assert.equal(await box.getAttribute('aria-describedby'),'sa-ongoing-help');
   await box.focus();await page.keyboard.press('Space');
   await cards.first().locator('a[href="https://example.org/register/110"]').waitFor();
   assert.ok(await box.isChecked());assert.equal(calls.at(-1).checked,true);
   assert.ok(await box.evaluate(n=>n===document.activeElement),'Updating results preserves checkbox focus');
   const badge={nb:'Pågår',en:'Ongoing',es:'En curso'}[lang];
   assert.equal(await cards.first().locator('.sa-course-ongoing').innerText(),badge);
   assert.equal(await root.locator('[data-cards] .sa-course-ongoing').count(),3);
   await page.screenshot({path:out+'/option-'+lang+'-'+width+'.png'});
   await root.locator('[data-more]').click();assert.equal(await root.locator('[data-cards] .sa-course-ongoing').count(),4);
   assert.equal(await cards.nth(1).locator('a[href*="/register/"]').count(),0,'Full ongoing course has no invented registration link');
   const audit=await new AxeBuilder({page}).include('#salsanor-assistent').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
   audits.push({lang,width,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});
   assert.deepEqual(audit.violations.map(x=>({id:x.id,nodes:x.nodes.map(n=>n.target)})),[]);
   await page.screenshot({path:out+'/courses-'+lang+'-'+width+'.png'});
   await root.locator('[data-back]').click();await root.locator('nav [data-go="courses"]').click();
   await cards.first().locator('a[href="https://example.org/register/110"]').waitFor();assert.ok(await box.isChecked(),'Choice retained between views');
   await box.focus();await page.keyboard.press('Space');await cards.first().locator('a[href="https://example.org/register/120"]').waitFor();
   assert.equal(calls.at(-1).checked,false);assert.equal(await cards.count(),3,'New choice resets pagination');
   await root.locator('[data-filters] input[name="q"]').fill('nybegynner');await root.locator('[data-filters] button[type="submit"]').click();
   await page.waitForFunction(()=>!document.querySelector('[data-course-status]').textContent.includes('…'));
   assert.equal(calls.at(-1).body.q,'nybegynner');assert.equal(calls.at(-1).checked,false);
   checks.push({lang,width,passed:true});await context.close();
  }
  assert.deepEqual(errors,[]);
  const report={passed:true,checks,axeAudits:audits,pageErrors:errors};
  await fs.writeFile(out+'/browser-tests.json',JSON.stringify(report,null,2)+'\n');
  console.log(JSON.stringify({passed:true,scenarios:checks.length,axeAudits:audits.length,pageErrors:errors}));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
