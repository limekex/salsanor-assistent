const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises'),path=require('node:path');
// Public /events response from salsanor.no on 2026-12-02: HTTP 200, four events,
// and categories encoded as an object because the PHP term array had sparse keys.
(async()=>{
 const sample=JSON.parse(await fs.readFile(path.join(__dirname,'fixtures/events-sparse-categories.json'),'utf8'));
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const checks=[],errors=[];
 try{
  const page=await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));let data=sample,fail=false,lastCategory;
  await page.route(u=>(u.searchParams.get('rest_route')||u.pathname).endsWith('/events'),route=>{lastCategory=new URL(route.request().url()).searchParams.get('category');return fail?route.fulfill({status:503,json:{error:'events_unavailable'}}):route.fulfill({json:data})});
  await page.goto(process.env.SALSA_PHASE_B_SITE||'http://127.0.0.1:9418');await page.locator('.sa-launcher').press('Enter');await page.locator('nav [data-go="events"]').click();
  const form=page.locator('[data-events-filter]'),categories=form.locator('[name="category"]'),cards=page.locator('[data-events-results] article'),status=page.locator('[data-events-status]');
  for(const shape of ['legacy-object','array','empty']){
   data={...sample,categories:shape==='legacy-object'?sample.categories:shape==='array'?Object.values(sample.categories):[]};
   if(shape!=='legacy-object')await form.locator('button').click();
   await page.waitForFunction(n=>document.querySelectorAll('[data-events-results] article').length===n,sample.items.length);
   assert.equal(await categories.locator('option').count(),1+Object.values(data.categories).length);assert.ok(!(await status.innerText()).includes('kunne ikke'));
   for(const item of sample.items)assert.ok(await page.locator('[data-events-results]').getByRole('heading',{name:item.title,exact:true}).count()>0);
   assert.deepEqual(await page.locator('[data-events-results] h3 a').evaluateAll(links=>links.map(a=>({title:a.textContent,url:a.href}))),sample.items.map(({title,url})=>({title,url})));
   if(shape!=='empty'){
    const id=String(Object.values(data.categories)[0].id);await categories.selectOption(id);await form.locator('button').click();await page.waitForFunction(n=>document.querySelectorAll('[data-events-results] article').length===n,sample.items.length);assert.equal(lastCategory,id);assert.equal(await categories.inputValue(),id);
   }
   checks.push(shape+' renders all four actual events and category options');
  }
  await page.screenshot({path:'verification/phase-c/calendar-fixed.png'});
  fail=true;await form.locator('button').click();await page.waitForFunction(()=>document.querySelector('[data-events-status]').textContent.includes('kunne ikke'));assert.equal(await cards.count(),0);checks.push('Real server failure still shows fallback');
  assert.deepEqual(errors,[]);await fs.writeFile('verification/phase-c/calendar-categories-tests.json',JSON.stringify({passed:true,checks,pageErrors:errors},null,2)+'\n');console.log(JSON.stringify({passed:true,checks:checks.length,pageErrors:errors}));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
