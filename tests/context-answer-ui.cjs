// Visual reading flow and compatibility with pre-0.10.3 cached HTML. Isolated fixture only.
const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises');
const base='http://127.0.0.1:9418',out='verification/context-help';
(async()=>{
 const samples=JSON.parse(await fs.readFile(out+'/samples.json','utf8')).nb;
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const checks=[],errors=[];
 try {
  const page=await browser.newPage({viewport:{width:1024,height:850},reducedMotion:'reduce'});
  page.on('pageerror',e=>errors.push(e.message));
  await page.route('**/*',r=>{
   const u=new URL(r.request().url()),path=u.searchParams.get('rest_route')||u.pathname;
   if(u.origin!==base)return r.abort();
   if(path.endsWith('/context/help'))return r.fulfill({json:r.request().postDataJSON().intent==='overview'?samples.course:samples.courseDetails});
   if(path.endsWith('/context'))return r.fulfill({json:samples.course.context});
   return r.continue();
  });
  await page.goto(base);await page.waitForFunction(()=>document.querySelector('.sa-launcher').tagName==='BUTTON');
  const root=page.locator('#salsanor-assistent');await root.locator('.sa-launcher').press('Enter');await root.locator('[data-page-actions] button').nth(2).waitFor();
  for(const width of [1024,320]) {
   await page.setViewportSize({width,height:850});await page.waitForTimeout(250);
   assert.equal(await root.locator('.sa-header').count(),1);
   await page.screenshot({path:out+'/home-live-'+width+'.png'});
  }
  checks.push('Contextual home at desktop and mobile with real browser clock');
  await root.locator('[data-page-caption]').evaluate(n=>n.textContent='Et langt kursnavn med ulike nivåer og perioder '.repeat(8));
  const body=await root.locator('.sa-body').boundingBox(),band=await root.locator('[data-page-scope]').boundingBox();
  assert.ok(body.height>150&&band.height<=255,'Long context keeps reading space');
  const prefix=await root.locator('[data-page-prefix]').boundingBox(),caption=await root.locator('[data-page-caption]').boundingBox();
  assert.ok(prefix.y>=band.y&&caption.y>=band.y,'Long context starts inside its scrollable band, without clipping its first lines');
  await root.locator('[data-page-actions] button').first().click();await root.locator('.sa-context-facts').waitFor();
  checks.push('Long subject scrolls inside the context band without hiding the answer body');
  await page.setViewportSize({width:640,height:900});await page.addStyleTag({content:'html{font-size:200% !important}'});
  await root.locator('.sa-context-primary').scrollIntoViewIfNeeded();
  const cta=await root.locator('.sa-context-primary').boundingBox();
  assert.ok(cta.x>=0&&cta.x+cta.width<=641&&cta.y>=0&&cta.y+cta.height<=900);
  assert.ok(await root.locator('.sa-body').evaluate(n=>n.scrollWidth<=n.clientWidth+1));
  await page.screenshot({path:out+'/answer-zoom-200.png'});
  checks.push('200 percent text size keeps the registration action reachable without horizontal overflow');
  await page.close();
  const cached=await browser.newPage({viewport:{width:1024,height:850},reducedMotion:'reduce'});cached.on('pageerror',e=>errors.push(e.message));
  await cached.route('**/*',async r=>{
   const u=new URL(r.request().url()),path=u.searchParams.get('rest_route')||u.pathname;
   if(u.origin!==base)return r.abort();
   if(r.request().resourceType()==='document') {
    const response=await r.fetch();let html=await response.text();
    html=html.replace(/<small data-page-prefix>.*?<\/small>/s,'').replace(/<p[^>]*data-general-caption[^>]*>.*?<\/p>/s,'').replace(/<p data-context-status[^>]*>.*?<\/p>/s,'').replace(/<button[^>]*data-search-again[^>]*>.*?<\/button>/s,'');
    return r.fulfill({response,body:html});
   }
   if(path.endsWith('/context/help'))return r.fulfill({json:samples.course});
   if(path.endsWith('/context'))return r.fulfill({json:samples.course.context});
   if(path.endsWith('/ask'))return r.fulfill({json:{type:'answer',answer:{id:123,title:'Public answer',html:'<p>Still usable.</p>',url:base+'/faq/'}}});
   return r.continue();
  });
  await cached.goto(base);await cached.waitForFunction(()=>document.querySelector('.sa-launcher').tagName==='BUTTON');
  const legacy=cached.locator('#salsanor-assistent');await legacy.locator('.sa-launcher').press('Enter');
  await legacy.locator('[data-page-actions] button').first().waitFor();
  assert.equal(await legacy.locator('.sa-body [data-page-scope]').count(),0);
  await legacy.locator('[data-page-toggle]').click();
  await legacy.locator('[data-faq-search] textarea').fill('Question');await legacy.locator('[data-faq-search] button').click();await legacy.getByRole('heading',{name:'Public answer'}).waitFor();
  assert.equal(await legacy.locator('[data-faq-search]').isVisible(),true);
  checks.push('Older cached markup gains the context header field and keeps search usable');
  assert.deepEqual(errors,[]);const report={passed:true,checks,pageErrors:errors};await fs.writeFile(out+'/answer-ui.json',JSON.stringify(report,null,2)+'\n');console.log(JSON.stringify(report));
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
