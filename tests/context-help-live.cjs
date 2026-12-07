// Real public WordPress requests, including a deliberately broken reverse permalink lookup.
const {chromium}=require('playwright'),assert=require('node:assert/strict');
const fs=require('node:fs/promises'),{execFileSync}=require('node:child_process');
const fixture=mode=>execFileSync('php',[__dirname+'/context-help-live.php',mode],{encoding:'utf8'});
(async()=>{
 const ids=JSON.parse(fixture('create')),checks=[],errors=[],responses=[];
 let browser;
 try {
  browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
  for(const lang of ['nb','en','es']) {
   const page=await browser.newPage({viewport:{width:1280,height:900},reducedMotion:'reduce'});
   page.on('pageerror',e=>errors.push(e.message));
   page.on('response',async r=>{if(r.url().includes('context/help')||r.url().includes('context%2Fhelp'))responses.push({status:r.status(),body:await r.json()});});
   await page.goto(`http://127.0.0.1:9418/?p=${ids[lang]}&sa_lang=${lang}`);
   await page.waitForFunction(()=>document.querySelector('.sa-launcher')?.tagName==='BUTTON');
   await page.evaluate(id=>history.replaceState({},'',`/?p=${id}`),ids[lang]);
   const root=page.locator('#salsanor-assistent'),menu=root.locator('[data-page-actions]');
   await root.locator('.sa-launcher').press('Enter');
   await menu.locator('button').waitFor();
   assert.equal(await menu.locator('button').count(),1);
   assert.match(await root.locator('[data-page-caption]').innerText(),new RegExp('Rhythm article '+lang));
   await menu.locator('button').press('Enter');
   await page.waitForFunction(()=>document.querySelector('[name="instrument"]')?.value==='clave');
   assert.equal(await root.locator('[name="program"]').inputValue(),'0123456789abcdef');
   assert.equal(await root.locator('[data-beat-player] iframe').count(),0);
   checks.push('Real REST to visible article action to selected Son clave, no autoplay: '+lang);
   if(lang==='nb') {
    await root.locator('[data-close]').click();fixture('unpublish');
    await root.locator('.sa-launcher').click();
    await page.waitForResponse(r=>(r.url().includes('context/help')||r.url().includes('context%2Fhelp'))&&r.status()===200);
    await page.waitForFunction(()=>document.querySelector('[data-page-actions]').hidden&&!document.querySelector('.sa-loading'));
    assert.equal(await menu.locator('button').count(),0);checks.push('Unpublished article loses its action on next open');
   }
   await page.close();
  }
  assert.deepEqual(errors,[]);assert.ok(responses.some(r=>r.body.context?.type==='article'));
  await fs.mkdir('verification/context-help',{recursive:true});await fs.writeFile('verification/context-help/live-browser.json',JSON.stringify({passed:true,checks,errors,responses},null,2)+'\n');
  console.log(JSON.stringify({passed:true,checks:checks.length,errors}));
 } finally {await browser?.close();fixture('cleanup');}
})().catch(e=>{console.error(e);process.exitCode=1;});
