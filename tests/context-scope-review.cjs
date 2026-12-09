// Review regressions: the persistent header must expire and tolerate old translations.
const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises');
const base='http://127.0.0.1:9418',out='verification/context-help';
(async()=>{
 const samples=JSON.parse(await fs.readFile(out+'/samples.json','utf8'));
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const checks=[],failures=[],errors=[];
 try {
  for(const lang of ['nb','en','es']) for(const scenario of ['expiry','unpublished','cached','refresh']) {
   const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'}),page=await context.newPage();
   page.on('pageerror',e=>errors.push(e.message));page.setDefaultTimeout(8000);
   let missing=false,delay=false,release;const pending=new Promise(resolve=>release=resolve);
   const type=scenario==='cached'?'membership':'article';
   await page.route('**/*',async route=>{
    const req=route.request(),u=new URL(req.url()),path=u.searchParams.get('rest_route')||u.pathname;
    if(u.origin!==base)return route.abort();
    if(req.resourceType()==='document'&&scenario==='cached') {
     const response=await route.fetch();let html=await response.text();
     html=html.replace(/data-strings="([^"]+)"/,(_,encoded)=>{
      const strings=JSON.parse(encoded.replace(/&quot;/g,'"').replace(/&#039;/g,"'").replace(/&lt;/g,'<').replace(/&gt;/g,'>').replace(/&amp;/g,'&'));
      for(const key of ['contextViewing','contextScope','contextAnswer'])delete strings[key];
      return 'data-strings="'+JSON.stringify(strings).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;')+'"';
     }).replace(/<button[^>]*data-search-again[^>]*>.*?<\/button>/s,'');
     return route.fulfill({response,body:html});
    }
    if(path.endsWith('/context'))return route.fulfill({json:samples[lang][missing?'unknown':type].context});
    if(path.endsWith('/context/help')) {
     if(delay)await pending;
     return route.fulfill({json:samples[lang][missing?'unknown':type+(req.postDataJSON().intent==='overview'?'':'Details')]||samples[lang][type]});
    }
    return route.continue();
   });
   await page.clock.install();await page.goto(base+'/?sa_lang='+lang);
   await page.waitForFunction(()=>document.querySelector('.sa-launcher').tagName==='BUTTON');
   // Remove fixture language query from the context URL before opening.
   await page.evaluate(()=>history.replaceState({},'','/'));
   const root=page.locator('#salsanor-assistent'),band=root.locator('[data-page-scope]'),menu=root.locator('[data-page-actions]');
   await root.locator('.sa-launcher').click();await menu.locator('button').first().waitFor();
   try {
    if(scenario==='cached') {
     const strings=JSON.parse(await root.getAttribute('data-strings'));
     await menu.locator('button').first().click();await root.locator('.sa-context-facts').waitFor();
     assert.equal(await root.locator('[data-view="faq"] > h2').textContent(),strings.contextPage,'Old cached page must name the contextual answer, not Search results');
     assert.equal(await root.locator('[data-view="faq"] > h2').evaluate(n=>n===document.activeElement),true);
     await root.locator('[data-page-toggle]').click();
     const prefix=root.locator('[data-page-prefix]');
     assert.ok(!await prefix.isVisible()||(await prefix.textContent())!==(await root.locator('[data-page-caption]').textContent()),'Old translations must not repeat the search scope twice');
    } else if(scenario==='refresh') {
     delay=true;await page.clock.runFor(61000);
     assert.equal(await band.isVisible(),false,'An old title must hide while a slow refresh is pending');
     release();await menu.locator('button').first().waitFor();
     assert.equal(await band.isVisible(),true,'Home help must recover after expiry even when the refresh is slow');
     assert.equal(await root.locator('[data-page-caption]').textContent(),samples[lang].article.subject);
    } else {
     await root.locator('nav [data-go="contact"]').click();assert.equal(await band.isVisible(),true);
     if(scenario==='expiry')await page.clock.runFor(61000);
     else {missing=true;await page.evaluate(()=>document.querySelector('#salsanor-assistent').salsanorContext.refresh());}
     assert.equal(await band.isVisible(),false,'Expired or withdrawn page identity must not survive in another view');
     assert.equal(await menu.locator('button').count(),0);
     assert.equal(await root.locator('[data-view="contact"]').isVisible(),true,'Invalidation must not navigate away');
    }
    checks.push({lang,scenario});
   } catch(error) {failures.push({lang,scenario,error:error.message});}
   release();await context.close();
  }
  const report={passed:!failures.length&&!errors.length,checks,failures,pageErrors:errors};
  await fs.writeFile(out+'/scope-review.json',JSON.stringify(report,null,2)+'\n');console.log(JSON.stringify(report));
  assert.ok(report.passed);
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
