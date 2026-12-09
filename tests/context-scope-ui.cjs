// Shared context field across page types and dialog views, including cached old markup.
const {chromium}=require('playwright'),AxeBuilder=require('@axe-core/playwright').default;
const assert=require('node:assert/strict'),fs=require('node:fs/promises');
const base='http://127.0.0.1:9418',out='verification/context-help';
(async()=>{
 const samples=JSON.parse(await fs.readFile(out+'/samples.json','utf8'));
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const checks=[],views=[],audits=[],errors=[];
 try {
  for(const markup of ['current','cached']) for(const lang of ['nb','en','es']) {
   const context=await browser.newContext({viewport:{width:1024,height:850},reducedMotion:'reduce'}),page=await context.newPage();
   page.setDefaultTimeout(8000);page.on('pageerror',e=>errors.push(e.message));
   let type='article';
   await page.route('**/*',async route=>{
    const req=route.request(),u=new URL(req.url()),path=u.searchParams.get('rest_route')||u.pathname;
    if(u.origin!==base)return route.abort();
    if(req.resourceType()==='document'&&markup==='cached') {
     const response=await route.fetch();let html=await response.text();
     html=html.replace(/\s*<div class="sa-page-scope"[\s\S]*?(?=<div class="sa-body">)/,'');
     html=html.replace('<div class="sa-body">','<div class="sa-body"><div data-page-scope class="sa-page-scope" hidden><span data-page-caption>Om: Gammel sidetittel</span><button type="button" data-page-toggle>Search</button></div>');
     html=html.replace(/<p[^>]*data-general-caption[^>]*>.*?<\/p>/s,'').replace(/<p data-context-status[^>]*>.*?<\/p>/s,'');
     return route.fulfill({response,body:html});
    }
    if(path.endsWith('/context'))return route.fulfill({json:samples[lang][type].context});
    if(path.endsWith('/context/help'))return route.fulfill({json:samples[lang][type+(req.postDataJSON().intent==='overview'?'':'Details')]||samples[lang][type]});
    if(/\/faqs\/\d+$/.test(path))return route.fulfill({json:{answer:{id:123,title:'A specific answer',html:'<p>Answer content.</p>',url:base+'/faq/'}}});
    if(path.endsWith('/faqs'))return route.fulfill({json:{items:[],topics:[],more:false}});
    if(path.endsWith('/courses'))return route.fulfill({json:{items:[],total:0,filters:{period:[],level:[],style:[]},now:1,expires_at:61}});
    if(path.endsWith('/events'))return route.fulfill({json:{items:[],categories:[],more:false}});
    if(path.endsWith('/rhythms'))return route.fulfill({json:{machines:[{id:'salsa',title:'Salsa',instruments:[{id:'clave',title:'Clave',programs:[{key:'0123456789abcdef',title:'Son clave'}]}]}]}});
    return route.continue();
   });
   await page.goto(base+'/?sa_lang='+lang);
   await page.waitForFunction(()=>document.querySelector('.sa-launcher').tagName==='BUTTON');
   const root=page.locator('#salsanor-assistent'),band=root.locator('[data-page-scope]'),menu=root.locator('[data-page-actions]');
   async function field(expected) {
    assert.equal(await band.count(),1);
    assert.equal(await band.isVisible(),true,`${markup}/${lang}/${type}: context must have its own visible field`);
    assert.equal(await root.locator('.sa-body [data-page-scope]').count(),0);
    assert.equal(await root.locator('[data-page-caption]').textContent(),expected);
    assert.ok(await root.locator('[data-page-prefix]').textContent());
    for(const width of [320,1280]) {
     await page.setViewportSize({width,height:850});
     await page.waitForFunction(()=>{const h=document.querySelector('.sa-header').getBoundingClientRect(),s=document.querySelector('[data-page-scope]').getBoundingClientRect();return Math.abs(h.x-s.x)<2&&Math.abs(h.width-s.width)<2&&Math.abs(h.bottom-s.y)<2;});
    }
   }
   for(type of ['article','faq','event','membership','courses','home','course']) {
    await page.evaluate(type=>{history.replaceState({},'','/'+type+'/');dispatchEvent(new PopStateEvent('popstate'));},type);
    await root.locator('.sa-launcher').click();await menu.locator('button').first().waitFor();
    const subject=samples[lang][type].subject;
    await field(subject);
    await menu.locator('button').first().click();
    await page.waitForFunction(()=>!document.querySelector('.sa-loading'));
    await field(subject);
    if(['event','membership'].includes(type)) {
     assert.equal(await root.locator('[data-faq-results] > h3').count(),0,'Page subject belongs only in the context field');
     assert.equal(await root.locator('[data-view="faq"] > h2').evaluate(n=>n===document.activeElement),true,'Answer title receives keyboard focus');
    }
    if(type==='article') {
     await root.getByRole('heading',{name:'A specific answer'}).waitFor();
     const audit=await new AxeBuilder({page}).include('#salsanor-assistent').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
     audits.push({markup,lang,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});assert.deepEqual(audit.violations,[]);
     await page.screenshot({path:out+`/scope-article-${markup}-${lang}.png`});
     await root.locator('[data-back]').click();await menu.locator('button').last().waitFor();
     await menu.locator('button').last().click();await root.locator('[data-beat-form]').waitFor();await field(subject);
     await root.locator('[data-back]').click();await menu.locator('button').first().waitFor();
     for(const view of ['courses','membership','contact','faq','events','rhythm']) {
      await root.locator(`nav [data-go="${view}"]`).click();await field(subject);
      views.push({markup,lang,view});
      await root.locator('[data-back]').click();await menu.locator('button').first().waitFor();
     }
    }
    await root.locator('[data-close]').click();checks.push({markup,lang,type});
   }
   type='article';await page.evaluate(()=>{history.replaceState({},'','/article/');dispatchEvent(new PopStateEvent('popstate'));});
   await root.locator('.sa-launcher').click();await menu.locator('button').first().waitFor();
   const strings=JSON.parse(await root.getAttribute('data-strings'));
   await root.locator('[data-page-toggle]').click();await field(strings.contextAll);
   assert.equal(await root.locator('[data-faq-search] textarea').evaluate(n=>n===document.activeElement),true);
   await root.locator('[data-page-toggle]').click();await menu.locator('button').first().waitFor();await field(samples[lang].article.subject);
   await root.locator('[data-close]').click();await context.close();
  }
  assert.deepEqual(errors,[]);
  await fs.writeFile(out+'/scope-ui.json',JSON.stringify({passed:true,checks,views,audits,pageErrors:errors},null,2)+'\n');
  console.log(JSON.stringify({passed:true,checks:checks.length,views:views.length,audits:audits.length,pageErrors:errors}));
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
