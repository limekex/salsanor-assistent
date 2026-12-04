const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises');
(async()=>{const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});try{
 const page=await browser.newPage({viewport:{width:1440,height:900}}),errors=[];page.setDefaultTimeout(15000);page.on('pageerror',e=>errors.push(e.message));await page.goto('http://127.0.0.1:9418');
 const root=page.locator('#salsanor-assistent'),figure=root.locator('[data-figure]');
 for(let i=0;i<2;i++){
  await root.locator('.sa-launcher').press('Enter');await root.locator('.sa-dialog-figure [data-animated="true"] canvas').waitFor();const box=await figure.locator('canvas').boundingBox();assert.ok(box.width>80&&box.height>100);if(!i)await page.screenshot({path:'verification/phase-c/bubble-rive.png'});
  await page.keyboard.press('Escape');assert.equal(await root.locator('.sa-launcher canvas').count(),1);
 }
 await root.locator('.sa-launcher').press('Enter');await root.locator('[data-orchestra-open]').click();await page.waitForFunction(()=>document.querySelectorAll('.sa-orchestra-dialog canvas').length===4);await root.getByRole('button',{name:'Lukk orkesteret'}).click();await root.locator('.sa-dialog-figure [data-animated="true"] canvas').waitFor();
 assert.deepEqual(errors,[]);await fs.writeFile('verification/phase-c/rive-tests.json',JSON.stringify({passed:true,checks:['Real Rive canvas stays visible in bubble dialog','Close and reopen retains one canvas','Orchestra opens all four and returns to assistant'],pageErrors:errors},null,2)+'\n');console.log('Rive bubble placement, reopen and orchestra passed.');
}finally{await browser.close()}})().catch(e=>{console.error(e);process.exitCode=1});
