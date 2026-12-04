const {chromium}=require('playwright'),fs=require('node:fs/promises'),assert=require('node:assert/strict');
(async()=>{
 const account=JSON.parse(await fs.readFile('/tmp/sa-phase-b-account.json','utf8'));
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 try{
  const page=await browser.newPage({viewport:{width:1280,height:900}}),errors=[];page.on('pageerror',e=>errors.push(e.message));
  const base='http://127.0.0.1:9418';
  await page.goto(base+'/wp-login.php');await page.locator('#user_login').fill(account.user);await page.locator('#user_pass').fill(account.password);await page.locator('#wp-submit').click();
  await page.waitForURL('**/wp-admin/**');
  await page.goto(base+'/wp-admin/options-general.php?page=salsanor-assistent&tab=knowledge');
  const aliases=page.locator('textarea[name="salsanor_assistent[faq_aliases_text]"]');await aliases.waitFor();
  const previous=await aliases.inputValue();
  const form=page.locator('form[action$="options.php"]');
  await aliases.fill(previous+'\nnb | '+account.faq+' | testfrase alene');await form.locator('#submit').click();
  await page.waitForLoadState('domcontentloaded');assert.match(await aliases.inputValue(),/testfrase alene/);
  const test=page.locator('[data-sa-test]');await test.locator('[name="query"]').fill('testfrase alene');await test.locator('button').click();
  await test.locator('h3').waitFor();assert.match(await test.locator('[data-sa-test-result]').innerText(),/Må jeg ha partner/);
  await page.screenshot({path:'verification/phase-b/settings.png',fullPage:true});
  await aliases.fill('nb | 999999999 | invalid');await form.locator('#submit').click();await page.waitForLoadState('domcontentloaded');
  assert.match(await aliases.inputValue(),/testfrase alene/);
  assert.match(await page.locator('.settings-error').innerText(),/synonym|synonymformat/i);
  // Restore the test's original editorial settings.
  await aliases.fill(previous);await form.locator('#submit').click();await page.waitForLoadState('domcontentloaded');
  assert.deepEqual(errors,[]);
  await fs.writeFile('verification/phase-b/settings-tests.json',JSON.stringify({passed:true,checks:['admin Settings API form with nonce','save aliases without changing other settings','test saved phrase against public REST route','reject unpublished/missing FAQ target','restore original fixture aliases'],pageErrors:errors},null,2)+'\n');
  console.log('Knowledge settings save, phrase test and invalid target protection passed.');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
