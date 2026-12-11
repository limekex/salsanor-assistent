const {chromium}=require('playwright'), AxeBuilder=require('@axe-core/playwright').default, assert=require('node:assert/strict'), fs=require('node:fs/promises');
const base='http://127.0.0.1:9418', out='verification/invitations';
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const errors=[],checks=[],audits=[],fixture=JSON.parse(await fs.readFile('/tmp/sa-invitations-fixture-state.json','utf8'));
 try {
  const context=await browser.newContext({viewport:{width:1280,height:900}}),page=await context.newPage(); page.setDefaultTimeout(10000);page.setDefaultNavigationTimeout(30000);page.on('pageerror',e=>errors.push(e.message));
  await page.route(url=>!url.href.startsWith(base+'/'),route=>route.abort());
  const account=JSON.parse(await fs.readFile('/tmp/sa-phase-b-account.json','utf8'));
  await page.goto(base+'/wp-login.php');await page.waitForFunction(()=>document.activeElement?.id==='user_login');await page.locator('#user_login').fill(account.user);await page.locator('#user_pass').fill(account.password);await page.locator('#wp-submit').click();await page.waitForURL('**/wp-admin/**');
  const settingsURL=base+'/wp-admin/options-general.php?page=salsanor-assistent&tab=invitations';
  await page.goto(settingsURL,{waitUntil:'domcontentloaded'});
  const root=page.locator('[data-invitation-settings]'),preview=page.locator('[data-invitation-preview]');
  assert.equal(await root.locator('[data-inv-setting="enabled"]').isChecked(),false);
  assert.equal(await root.locator('[data-inv-setting="delay_seconds"]').inputValue(),'45');
  const delayField=root.locator('[data-inv-setting="delay_seconds"]').locator('..');
  const info=delayField.locator('.sa-help-toggle'),tip=delayField.locator('[role="tooltip"]');
  assert.equal(await tip.isVisible(),false);
  await info.hover();await tip.waitFor({state:'visible'});await tip.hover();await page.waitForTimeout(250);
  assert.equal(await tip.isVisible(),true,'Pointer may move onto the explanation');
  await page.keyboard.press('Escape');assert.equal(await tip.isVisible(),false,'Escape dismisses hover help');
  await info.focus();await tip.waitFor({state:'visible'});assert.equal(await info.getAttribute('aria-expanded'),'true');
  await page.keyboard.press('Escape');assert.equal(await info.evaluate(n=>n===document.activeElement),true,'Escape keeps focus');
  await info.click();await tip.waitFor({state:'visible'});await info.click();assert.equal(await tip.isVisible(),false,'Click toggles pinned explanation');
  await info.click();await root.locator('[data-inv-setting="delay_seconds"]').click();assert.equal(await tip.isVisible(),false,'Outside click closes help');
  checks.push('Info boxes support hover onto content, keyboard focus, Escape, click and outside dismissal');
  const limits={delay_seconds:10,bubble_height_percent:80,cooldown_hours:48,max_per_week:3,repeat_days:45,dismiss_days:14,display_seconds:30};
  for(const [key,value] of Object.entries(limits))await root.locator('[data-inv-setting="'+key+'"]').fill(String(value));
  const pick=async(field,id)=>{
   const input=field.locator('[role="combobox"]');await input.fill(String(id));await field.getByRole('option').filter({hasText:'#'+id+' ·'}).waitFor();
   await input.press('ArrowDown');await input.press('Enter');assert.ok((await input.inputValue()).startsWith('#'+id+' ·'));
  };
  for(const lang of ['nb','en','es']){await root.locator('[data-add-pilot]').click();await pick(root.locator('[data-pilot-page]').last(),fixture.pages[lang].id);}
  await root.locator('[data-add-invitation]').click();
  const row=root.locator('[data-invitation]').first(),field=key=>row.locator('[data-inv-key="'+key+'"]');
  await field('enabled').check();await field('lang').selectOption('nb');await field('text').fill('Vil du vite mer om siden?');await field('action_label').fill('Vis hjelp');await field('target_type').selectOption('article');
  await field('from').fill('2026-12-01T00:00');await field('until').fill('2027-02-01T00:00');
  assert.equal(await row.locator('[data-inv-reference]:visible').count(),0,'No irrelevant references for page help');
  await field('type').selectOption('fact');assert.equal(await row.locator('[data-inv-reference]:visible').count(),1);
  await pick(row.locator('[data-inv-reference="page_id"]'),fixture.pages.nb.id);
  await field('type').selectOption('activity');await field('source_type').selectOption('event');
  assert.deepEqual(await row.locator('[data-inv-reference]:visible').evaluateAll(nodes=>nodes.map(n=>n.dataset.invReference)),['occurrence_id']);
  await field('source_type').selectOption('course');assert.deepEqual(await row.locator('[data-inv-reference]:visible').evaluateAll(nodes=>nodes.map(n=>n.dataset.invReference)),['period_id','group_id']);
  assert.equal(await field('action_type').isVisible(),true);await field('action_type').selectOption('registration');assert.ok(await row.locator('[data-inv-action-type] [role="tooltip"]').textContent());
  await field('source_type').selectOption('period');assert.deepEqual(await row.locator('[data-inv-reference]:visible').evaluateAll(nodes=>nodes.map(n=>n.dataset.invReference)),['period_id']);
  assert.equal(await field('action_type').isVisible(),false);
  await field('type').selectOption('help');
  await preview.locator('[name="lang"]').selectOption('nb');await preview.locator('[name="url"]').fill(fixture.pages.nb.url);await preview.locator('[name="at"]').fill('2026-12-11T12:00');
  const submit=preview.locator('[type="submit"]');
  async function previewResult(){const response=page.waitForResponse(r=>r.request().method()==='POST'&&decodeURIComponent(r.url()).includes('/invitations/preview'));await submit.click();const result=await response;assert.equal(result.status(),200);return result.json();}
  assert.equal((await previewResult()).reason,'disabled');await root.locator('[data-inv-setting="enabled"]').check();
  let data=await previewResult();assert.equal(data.invitation.text,'Vil du vite mer om siden?');
  const firstId=data.invitation.id;
  await field('priority').fill('100');await root.locator('[data-add-invitation]').click();
  const second=root.locator('[data-invitation]').last(),secondField=key=>second.locator('[data-inv-key="'+key+'"]');
  await secondField('enabled').check();await secondField('lang').selectOption('nb');await secondField('text').fill('Et annet tips');await secondField('action_label').fill('Vis hjelp');await secondField('priority').fill('25');
  await secondField('from').fill('2026-12-01T00:00');await secondField('until').fill('2027-02-01T00:00');
  const weighted=await previewResult();assert.equal(weighted.reason,'rotation');assert.equal(weighted.invitations.length,2);
  assert.equal(await preview.locator('.sa-invitation-preview-card').count(),2);const shares=await preview.locator('.sa-invitation-share').allTextContents();assert.ok(shares[0].includes('80%')&&shares[1].includes('20%'));
  checks.push('Preview shows all eligible invitations with relative weighted shares');
  await second.locator('[data-remove-invitation]').click();await field('priority').fill('50');

  for(const lang of ['nb','en','es']){
   await field('lang').selectOption(lang);await preview.locator('[name="lang"]').selectOption(lang);await preview.locator('[name="url"]').fill(fixture.pages[lang].url);
   data=await previewResult();assert.equal(data.invitation.lang,lang);assert.equal(await preview.locator('.sa-invitation-preview-card').getAttribute('lang'),lang);
  }
  await field('lang').selectOption('nb');data=await previewResult();assert.equal(data.invitation,null);assert.equal(data.candidates[0].reason,'language');
  await preview.locator('[name="lang"]').selectOption('nb');await preview.locator('[name="url"]').fill(fixture.pages.nb.url);
  await previewResult();await field('text').fill('Redigert budskap');assert.equal(await preview.locator('.sa-invitation-preview-card').count(),0,'Editing removes stale preview');
  await field('type').selectOption('fact');await previewResult();
  await root.locator('xpath=ancestor::form').locator('#submit').click();await page.waitForURL('**/*settings-updated=true');
  assert.equal(await field('type').inputValue(),'fact');assert.equal(await field('text').inputValue(),'Redigert budskap');
  await page.waitForFunction(()=>document.querySelector('[data-inv-reference="page_id"] [role="combobox"]').value.includes('Invitation browser nb'));
  assert.equal(await field('id').inputValue(),firstId,'ID survives save');
  assert.equal(await root.locator('[data-pilot-page]').count(),3);
  for(const [key,value] of Object.entries(limits))assert.equal(await root.locator('[data-inv-setting="'+key+'"]').inputValue(),String(value));
  checks.push('Revisit limits survive Settings API save; registration action appears only for a course group');
  checks.push('Actual Settings API save, stable ID, keyboard pickers, conditional fields and three preview languages');
  const helpCoverage=await page.locator('.sa-settings').evaluate(root=>{
   const ids=[...root.querySelectorAll('[id]')].map(n=>n.id);
   const fields=[...root.querySelectorAll('[data-invitation-settings] input:not([type="hidden"]),[data-invitation-settings] select,[data-invitation-settings] textarea,[data-invitation-preview] input,[data-invitation-preview] select')];
   return {unique:new Set(ids).size===ids.length,missing:fields.filter(n=>!n.getAttribute('aria-describedby')?.split(' ').some(id=>document.getElementById(id)?.matches('[role="tooltip"]'))).map(n=>n.id)};
  });assert.equal(helpCoverage.unique,true);assert.deepEqual(helpCoverage.missing,[]);
  checks.push('Saved and dynamically added fields retain unique IDs, accessible labels and associated help');
  // Cookie authentication still requires a REST nonce; the HTTP layer is not bypassed.
  const auth=await preview.evaluate(async form=>{
   const response=await fetch(form.dataset.endpoint,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({})});return response.status;
  });assert.equal(auth,401);checks.push('Authenticated request without REST nonce is rejected');
  for(const width of [1280,390]){
   await page.setViewportSize({width,height:900});const a=await new AxeBuilder({page}).include('.sa-settings').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
   assert.deepEqual(a.violations,[]);audits.push({width,violations:a.violations,incomplete:a.incomplete.map(x=>x.id)});
   assert.ok(await root.evaluate(n=>n.getBoundingClientRect().right<=document.documentElement.clientWidth+1),'No admin content overflow');
   const previewInfo=preview.locator('.sa-help-toggle').last(),previewTip=preview.locator('[role="tooltip"]').last();
   await previewInfo.scrollIntoViewIfNeeded();await previewInfo.click();await previewTip.waitFor({state:'visible'});
   const rect=await previewTip.boundingBox();assert.ok(rect.x>=0&&rect.x+rect.width<=width&&rect.y>=0&&rect.y+rect.height<=900,'Help stays within viewport');
   const helpAudit=await new AxeBuilder({page}).include('.sa-settings').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();assert.deepEqual(helpAudit.violations,[]);audits.push({width,state:'help open',violations:[],incomplete:helpAudit.incomplete.map(x=>x.id)});
   await page.screenshot({path:out+'/help-'+width+'.png'});await page.keyboard.press('Escape');
   await page.screenshot({path:out+'/admin-'+width+'.png',fullPage:true});
  }
  const touchContext=await browser.newContext({storageState:await context.storageState(),viewport:{width:390,height:844},isMobile:true,hasTouch:true});
  const touchPage=await touchContext.newPage();touchPage.on('pageerror',e=>errors.push(e.message));await touchPage.route(url=>!url.href.startsWith(base+'/'),route=>route.abort());
  await touchPage.goto(settingsURL,{waitUntil:'networkidle'});
  const touchField=touchPage.locator('[data-inv-setting="delay_seconds"]').locator('..'),touchInfo=touchField.locator('.sa-help-toggle'),touchTip=touchField.locator('[role="tooltip"]');
  await touchInfo.tap();await touchTip.waitFor({state:'visible'});assert.ok((await touchInfo.boundingBox()).width>=44,'Touch target is at least 44px');
  await touchPage.screenshot({path:out+'/help-touch.png'});await touchInfo.tap();assert.equal(await touchTip.isVisible(),false);await touchContext.close();
  checks.push('Emulated touch opens and closes help with a 44px target');
  // A delayed old response must not reinsert a preview after the editor changes its inputs.
  let release;const gate=new Promise(resolve=>release=resolve);let started;
  const arrived=new Promise(resolve=>started=resolve);
  await page.route('**/*',async route=>{
   if(decodeURIComponent(route.request().url()).includes('/invitations/preview')){started();await gate;return route.fulfill({json:{reason:'selected',invitation:{lang:'nb',text:'STALE',action:{label:'Old'}},candidates:[]}}).catch(()=>{});}
   return route.fallback();
  });
  await preview.locator('[name="url"]').fill(fixture.pages.nb.url);await preview.locator('[name="at"]').fill('2026-12-11T12:00');
  await submit.click();await arrived;await field('text').fill('Nyeste budskap');release();
  await page.waitForTimeout(150);assert.equal(await preview.locator('.sa-invitation-preview-card').count(),0);
  await row.locator('[data-remove-invitation]').click();assert.equal(await root.locator('[data-add-invitation]').evaluate(n=>n===document.activeElement),true);
  checks.push('Preview invalidation and keyboard focus after removing an invitation');
  assert.deepEqual(errors,[]);
  await fs.writeFile(out+'/browser.json',JSON.stringify({passed:true,checks,audits,pageErrors:errors},null,2)+'\n');
  console.log(JSON.stringify({passed:true,checks:checks.length,audits:audits.length,pageErrors:errors}));
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
