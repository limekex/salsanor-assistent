const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises');
(async()=>{const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});const errors=[],checks=[];
 try{
  const data=JSON.parse(await fs.readFile('verification/phase-c/course-search-response.json','utf8'));
  const page=await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));let fail=false;const queries=[];let courseQuery;
  await page.route(u=>(u.searchParams.get('rest_route')||u.pathname).endsWith('/ask'),route=>{queries.push(route.request().postDataJSON());return fail?route.fulfill({status:503,json:{error:'offline'}}):route.fulfill({json:data})});
  await page.route(u=>(u.searchParams.get('rest_route')||u.pathname).endsWith('/courses'),route=>{courseQuery=route.request().postDataJSON()?.q;return route.fulfill({status:503,json:{error:'fixture'}})});
  await page.goto('http://127.0.0.1:9418');await page.locator('.sa-launcher').press('Enter');await page.locator('[data-ask] textarea').fill('nybegynner');await page.locator('[data-ask] button').click();
  const result=page.locator('[data-faq-results]'),courses=result.locator('[data-course-results]');await courses.waitFor();
  assert.equal(await page.locator('[data-view="faq"] h2').innerText(),'Søkeresultater');assert.equal(await courses.locator('article h3').first().innerText(),'Salsa');assert.match(await courses.locator('article').first().innerText(),/Nybegynner/);
  assert.equal(await result.locator(':scope > :first-child').getAttribute('data-course-results'),'');assert.ok(await result.getByRole('heading',{name:'Relaterte spørsmål'}).isVisible());assert.ok(await result.getByRole('heading',{name:'Relevante artikler'}).count()>0);
  assert.equal(await courses.getByRole('link',{name:/Meld.*Salsa/}).first().getAttribute('href'),'https://example.org/register/102');checks.push('Actual RegiNor card format and links precede FAQ/articles');
  await page.screenshot({path:'verification/phase-c/course-results-mobile.png'});
  await page.locator('[data-faq-search] textarea').fill('nybegynner');await page.locator('[data-faq-search] button').click();await courses.waitFor();assert.equal(queries.at(-1).scope,'all');checks.push('Follow-up search keeps the unified search scope');
  await courses.getByRole('link',{name:'Se alle kurstreff'}).click();await page.waitForFunction(()=>document.querySelector('#salsanor-assistent').dataset.active==='courses');assert.equal(courseQuery,'nybegynner');checks.push('See all opens the course view with the same phrase');
  await page.locator('[data-back]').click();await page.locator('[data-back]').click();
  const clock=Math.floor(Date.now()/1000);await page.clock.install({time:new Date(clock*1000)});data.courses.now=clock;data.courses.expires_at=clock+2;
  await page.locator('[data-ask] textarea').fill('nybegynner');await page.locator('[data-ask] button').click();await courses.waitFor();fail=true;await page.clock.fastForward(2500);await courses.waitFor({state:'detached'});assert.equal(await result.locator('a[href^="https://example.org/register/"]').count(),0);checks.push('Expired course links removed even when refresh fails');
  assert.deepEqual(errors,[]);await fs.writeFile('verification/phase-c/course-search-browser-tests.json',JSON.stringify({passed:true,checks,pageErrors:errors},null,2)+'\n');console.log(JSON.stringify({passed:true,checks:checks.length,pageErrors:errors}));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
