const {chromium}=require('playwright'),fs=require('node:fs/promises'),assert=require('node:assert/strict');
(async()=>{
 const account=JSON.parse(await fs.readFile('/tmp/sa-phase-b-account.json','utf8'));
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 try{
  const page=await browser.newPage({viewport:{width:1280,height:900}}),errors=[];page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
  const base='http://127.0.0.1:9418',admin=base+'/wp-admin/options-general.php?page=salsanor-assistent&tab=assistant';
  await page.goto(base+'/wp-login.php',{waitUntil:'domcontentloaded'});await page.waitForTimeout(300);await page.locator('#user_login').fill(account.user);await page.locator('#user_pass').fill(account.password);await page.locator('#wp-submit').click();await page.waitForURL('**/wp-admin/**');await page.goto(admin,{waitUntil:'domcontentloaded'});
  const field=name=>page.locator(`[name="salsanor_assistent[${name}]"]`),save=async()=>{await page.locator('form[action$="options.php"] #submit').click();await page.waitForLoadState('domcontentloaded')};
  const original={};for(const name of ['size_desktop','size_mobile','shortcuts_selector'])original[name]=await field(name).inputValue();for(const name of ['shortcuts_enabled','shortcuts_replace'])original[name]=await field(name).isChecked();
  try{
   await field('size_desktop').fill('140');await field('size_mobile').fill('90');await field('shortcuts_selector').fill('AppMenu');await field('shortcuts_enabled').check();await field('shortcuts_replace').check();await save();
   assert.equal(await field('size_desktop').inputValue(),'140');assert.equal(await field('size_mobile').inputValue(),'90');assert.equal(await field('shortcuts_selector').inputValue(),'AppMenu');
   await field('size_desktop').locator('xpath=ancestor::section').screenshot({path:'verification/phase-c/settings-size.png'});await field('shortcuts_selector').locator('xpath=ancestor::section').screenshot({path:'verification/phase-c/settings-shortcuts.png'});
   const visitor=await browser.newPage();await visitor.goto(base);assert.equal(await visitor.locator('#salsanor-assistent').evaluate(n=>getComputedStyle(n).getPropertyValue('--sa-scale-desktop').trim()),'1.4');assert.equal(await visitor.locator('#salsanor-assistent').getAttribute('data-shortcuts-selector'),'AppMenu');await visitor.close();
   await field('shortcuts_selector').fill('  .MyAppMenu  ');await save();assert.equal(await field('shortcuts_selector').inputValue(),'.MyAppMenu');
   const custom=await browser.newPage();await custom.goto(base);assert.equal(await custom.locator('[data-shortcuts-open]').getAttribute('class'),'MyAppMenu');assert.equal(await custom.locator('#salsanor-assistent').getAttribute('data-shortcuts-selector'),'.MyAppMenu');await custom.close();
   await field('shortcuts_selector').fill('[');assert.equal(await field('shortcuts_selector').evaluate(n=>n.checkValidity()),false);assert.equal(await field('shortcuts_selector').getAttribute('aria-invalid'),'true');assert(await page.locator('#sa-shortcuts-error').isVisible());
   await field('shortcuts_selector').fill('.header [data-menu="app"]');assert.equal(await field('shortcuts_selector').evaluate(n=>n.checkValidity()),true);await save();assert.equal(await field('shortcuts_selector').inputValue(),'.header [data-menu="app"]');
   await field('shortcuts_selector').fill('');await save();assert.equal(await field('shortcuts_selector').inputValue(),'.AppMenu');
   await field('shortcuts_selector').locator('xpath=ancestor::section').screenshot({path:'verification/0.8.2/settings-shortcuts.png'});
   await field('shortcuts_enabled').uncheck();await save();assert.equal(await field('shortcuts_enabled').isChecked(),false);
  }finally{await page.goto(admin,{waitUntil:'domcontentloaded'});for(const [name,value]of Object.entries(original)){if(typeof value==='boolean')await field(name).setChecked(value);else await field(name).fill(value)}await save()}
  assert.deepEqual(errors,[]);await fs.writeFile('verification/0.8.2/settings-tests.json',JSON.stringify({passed:true,checks:['Settings API saves desktop/mobile size and AppMenu','Frontend receives saved size and selector','Shortcut toggle disables and restores','Custom selector saved and present on server-rendered trigger','Invalid CSS rejected with described error','Complex selector survives saving','Empty selector defaults to .AppMenu','Original fixture settings restored'],pageErrors:errors},null,2)+'\n');console.log('Size and AppMenu settings saved, rendered and restored.');
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
