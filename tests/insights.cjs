const {chromium}=require('playwright'),AxeBuilder=require('@axe-core/playwright').default,assert=require('node:assert/strict'),fs=require('node:fs/promises');
const base='http://127.0.0.1:9418',out='verification/insights';
(async()=>{
 const samples=JSON.parse(await fs.readFile('verification/context-help/samples.json','utf8'));
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const checks=[],audits=[],errors=[];
 async function audit(page,details){const a=await new AxeBuilder({page}).include(details.view==='admin'?'.sa-settings':'#salsanor-assistent').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();assert.deepEqual(a.violations,[]);audits.push({...details,violations:a.violations,incomplete:a.incomplete.map(x=>x.id)});}
 try {
  for(const lang of ['nb','en','es']) {
   const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'}),page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
   const calls=[];let allowed=true;
   await page.route('**/*',async route=>{
    const req=route.request(),u=new URL(req.url()),path=u.searchParams.get('rest_route')||u.pathname;if(u.origin!==base)return route.abort();
    if(path.endsWith('/context'))return route.fulfill({json:samples[lang].article.context});
    if(path.endsWith('/context/help'))return route.fulfill({json:samples[lang].article});
    if(path.endsWith('/insights')){const body=req.postDataJSON();calls.push(body);return route.fulfill({json:{accepted:allowed,measurement:{schema:1,event:body.event,value:body.value,language:lang,page_type:'article'}}});}
    if(/\/faqs\/\d+$/.test(path))return route.fulfill({json:{answer:{id:123,title:'Public answer',html:'<p>Answer content.</p>',url:base+'/faq/'}}});
    if(path.endsWith('/faqs'))return route.fulfill({json:{items:[],topics:[],more:false}});
    if(path.endsWith('/ask'))return route.fulfill({json:{type:'answer',search_measured:allowed,answer:{id:124,title:'Another answer',html:'<p>Current answer.</p>',url:base+'/faq/'}}});
    return route.continue();
   });
   await page.goto(base+'/?sa_lang='+lang);await page.waitForFunction(()=>document.querySelector('.sa-launcher').tagName==='BUTTON');
   await page.evaluate(()=>{history.replaceState({},'','/');window.saExternal=[];document.addEventListener('assistant_usage_measured',e=>saExternal.push(e.detail));document.addEventListener('assistant_search_measured',e=>saExternal.push(e.detail));});
   const root=page.locator('#salsanor-assistent');await root.locator('.sa-launcher').click();await root.locator('[data-page-actions] button').first().waitFor();
   await page.waitForFunction(()=>saExternal.some(x=>x.event==='context_shown'));
   assert.equal(calls.filter(x=>x.event==='panel_opened').length,1);assert.equal(calls.filter(x=>x.event==='context_shown').length,1);
   await page.evaluate(()=>document.querySelector('#salsanor-assistent').salsanorInsights.measure('context_shown'));
   assert.equal(calls.filter(x=>x.event==='context_shown').length,1);
   await root.locator('[data-page-actions] button').first().click();await root.locator('.sa-answer-rating').waitFor();
   for(const width of [320,390,1280]) {
    await page.setViewportSize({width,height:844});
    await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
    const boxes=await root.evaluate(n=>{const r=n.querySelector('.sa-answer-rating'),note=n.querySelector('.sa-panel-footer [data-orchestra-open]'),body=n.querySelector('.sa-body');return [r,note,body,...r.querySelectorAll('button'),r.querySelector('.sa-rating-caption')].map(x=>{const b=x.getBoundingClientRect();return {x:b.x,y:b.y,width:b.width,height:b.height,right:b.right,bottom:b.bottom};});});
    assert.ok(boxes[0].right<=boxes[1].x,'Rating is left of note');assert.ok(Math.abs(boxes[0].y-boxes[1].y)<1,'Rating shares note row');assert.ok(boxes[2].bottom<=boxes[0].y+1,'Footer does not cover answer');
    assert.ok(boxes.slice(3,5).every(b=>b.width>=44&&b.height>=44),'Touch targets preserved');
    const caption=boxes[5];assert.ok(caption.right<=boxes[3].x+1&&Math.abs(caption.y+caption.height/2-boxes[3].y-boxes[3].height/2)<1,'Caption and icons share one line: '+JSON.stringify({lang,width,caption,buttons:boxes.slice(3,5)}));
   }
   await page.setViewportSize({width:390,height:844});
   assert.equal(await root.locator('.sa-answer-rating button').allTextContents().then(x=>x.join('')),'','Icon-only buttons');
   await audit(page,{lang,view:'rating'});await page.screenshot({path:out+'/rating-'+lang+'.png'});
   const rating=root.locator('.sa-answer-rating button').first();await rating.focus();await rating.press('Enter');await page.waitForFunction(()=>saExternal.some(x=>x.event==='answer_rated'));
   const thanks=root.locator('.sa-answer-rating [role="status"]');await thanks.filter({hasText:/./}).waitFor();
   assert.equal(await thanks.evaluate(n=>n===document.activeElement),true);assert.equal(await root.locator('.sa-answer-rating button').count(),0);
   assert.equal(await root.locator('.sa-rating-caption').count(),0,'Thanks replaces caption and icons');
   await thanks.press('Enter');assert.equal(calls.filter(x=>x.event==='answer_rated').length,1);
   for(const body of calls)assert.deepEqual(Object.keys(body).sort(),['schema','event','value','lang','context_url'].sort());
   const external=await page.evaluate(()=>saExternal);assert.ok(!JSON.stringify(external).includes('http'));assert.ok(!JSON.stringify(external).includes('123'));
   await audit(page,{lang,view:'answer'});await page.screenshot({path:out+'/answer-'+lang+'.png'});
   allowed=false;const before=(await page.evaluate(()=>saExternal)).length;
   await root.locator('[data-page-toggle]').click();assert.equal(await root.locator('[data-page-toggle]').getAttribute('data-sa-action'),'context');assert.equal(await root.locator('.sa-answer-rating').count(),0);await root.locator('[data-faq-search] textarea').fill('hva er salsa');await root.locator('[data-faq-search] button').click();await root.getByRole('heading',{name:'Another answer'}).waitFor();
   await root.locator('.sa-answer-rating button').first().click();await root.locator('.sa-answer-rating [role="status"]').filter({hasText:/./}).waitFor();
   assert.equal((await page.evaluate(()=>saExternal)).length,before);
   await root.locator('[data-page-toggle]').click();await root.locator('[data-page-actions] button').first().waitFor();assert.equal(calls.filter(x=>x.event==='action_selected').at(-1).value,'context');
   await page.evaluate(()=>document.querySelector('#salsanor-assistent').dataset.searchStatistics='false');const count=calls.length;
   await root.locator('[data-close]').click();await root.locator('.sa-launcher').click();assert.equal(calls.length,count);
   checks.push('Visible context, dedupe, keyboard rating, bounded external schema and cached opt-out '+lang);await context.close();
  }
  const context=await browser.newContext({viewport:{width:1280,height:900}}),page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
  const account=JSON.parse(await fs.readFile('/tmp/sa-phase-b-account.json','utf8')),fixture=JSON.parse(await fs.readFile('/tmp/sa-insights-fixture-state.json','utf8'));
  await page.route(url=>!url.href.startsWith(base+'/'),route=>route.abort());
  await page.goto(base+'/wp-login.php');await page.waitForFunction(()=>document.activeElement?.id==='user_login');await page.locator('#user_login').fill(account.user);await page.locator('#user_pass').fill(account.password);await page.locator('#wp-submit').click();await page.waitForURL('**/wp-admin/**');
  await page.goto(base+'/wp-admin/options-general.php?page=salsanor-assistent&tab=statistics',{waitUntil:'domcontentloaded',timeout:30000});
  let row=page.locator('form[data-context-rule]').filter({has:page.getByRole('heading',{name:'hva er salsa',exact:true})});
  const choose=async(id)=>{const input=row.locator('[role="combobox"]');await input.fill(String(id));await row.getByRole('option').filter({hasText:'#'+id+' ·'}).click();};
  await choose(fixture.posts[1]);await row.locator('[value="link"]').click();await page.waitForURL('**/*sa_editorial_result=error');
  row=page.locator('form[data-context-rule]').filter({has:page.getByRole('heading',{name:'hva er salsa',exact:true})});await choose(fixture.posts[0]);await row.locator('[value="link"]').click();await page.waitForURL('**/*sa_editorial_result=saved');
  for(const width of [1280,390]){await page.setViewportSize({width,height:900});await audit(page,{view:'admin',width});await page.screenshot({path:out+'/admin-'+width+'.png',fullPage:true});}
  const draftForm=page.locator('form[data-context-rule]').filter({has:page.getByRole('heading',{name:'hvor er kurs',exact:true})});
  await draftForm.locator('[value="draft"]').click();await page.waitForURL('**/wp-admin/post.php?post=**&action=edit',{waitUntil:'domcontentloaded',timeout:30000});
  const draftId=Number(new URL(page.url()).searchParams.get('post'));fixture.posts.push(draftId);await fs.writeFile('/tmp/sa-insights-fixture-state.json',JSON.stringify(fixture));
  assert.equal(await page.locator('#original_post_status').inputValue(),'draft');
  await page.goto(base+'/wp-admin/options-general.php?page=salsanor-assistent&tab=statistics',{waitUntil:'domcontentloaded',timeout:30000});
  await page.locator('form').filter({has:page.locator('input[name="action"][value="sa_delete_search_stats"]')}).filter({has:page.locator('input[name="stat_id"][value="0"]')}).locator('button').click();
  await page.waitForLoadState('domcontentloaded');assert.equal(await page.locator('form[data-context-rule]').count(),0);assert.equal(await page.locator('.sa-report-scroll').count(),0);
  checks.push('Real admin nonce submission, wrong-language rejection, searchable FAQ linking and desktop/mobile reports');
  assert.deepEqual(errors,[]);const report={passed:true,checks,audits,pageErrors:errors};await fs.writeFile(out+'/browser.json',JSON.stringify(report,null,2)+'\n');console.log(JSON.stringify({passed:true,checks:checks.length,audits:audits.length,pageErrors:errors}));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
