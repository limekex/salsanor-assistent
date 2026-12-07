const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises');
const origin=process.env.SALSA_PHASE_B_SITE||'http://127.0.0.1:9418';
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const errors=[],checks=[],audio=[],requests=[];
 try{
  const context=await browser.newContext({viewport:{width:1440,height:900},reducedMotion:'reduce'});
  await context.exposeBinding('reportAudio',(_,data)=>audio.push(data));
  await context.addInitScript(()=>{
   const Native=window.AudioContext;
   if(Native)window.AudioContext=new Proxy(Native,{construct(Target,args){const ctx=new Target(...args);ctx.addEventListener('statechange',()=>window.reportAudio({state:ctx.state}));const close=ctx.close.bind(ctx);ctx.close=async()=>{await close();await window.reportAudio({state:'closed'})};const make=ctx.createBufferSource.bind(ctx);ctx.createBufferSource=()=>{const source=make(),start=source.start.bind(source);source.start=(...args)=>{window.reportAudio({state:'source-start'});return start(...args)};return source};return ctx}});
  });
  context.setDefaultTimeout(12000);const page=await context.newPage();page.on('pageerror',e=>errors.push(e.message));page.on('request',r=>requests.push(r.url()));
  const root=page.locator('#salsanor-assistent'),dialog=root.locator('.sa-dialog'),figure=root.locator('[data-figure]'),bubble=dialog.locator('.sa-panel');
  const open=async()=>{await root.locator('.sa-launcher').press('Enter');await dialog.waitFor()};
  // General help regressions; dedicated context tests cover the page-aware home.
  await page.goto(origin+'/?sa_lang=nb');await open();
  await root.locator('[data-ask] textarea').fill('parter');await root.locator('[data-ask] button').click();
  await page.waitForFunction(()=>document.querySelector('[data-faq-status]').textContent.includes('Mente du'));
  assert.ok(await root.locator('[data-faq-results] article').count()>0);checks.push('Typo leads to labeled FAQ suggestions');
  await page.keyboard.press('Escape');
  // Existing off-canvas configuration, including the case where the old opener is removed.
  await page.evaluate(()=>{
   const n=document.createElement('div');n.className='awb-off-canvas-wrap';n.dataset.id='123';document.body.append(n);
   const old=document.createElement('button');old.className='AppMenu';old.id='old-shortcut';old.textContent='Old shortcuts';document.body.append(old);
   window.off_canvas_123={on_click:'yes',on_click_element:'.AppMenu'};
   window.menuCalls=[];window.awbOffCanvas={open_off_canvas:(id)=>window.menuCalls.push({id,assistantOpen:document.querySelector('.sa-dialog').open})};
   document.body.append(document.createElement('span'));
  });
  await open();await root.locator('[data-shortcuts-open]').click();
  await page.waitForFunction(()=>window.menuCalls.length===1);
  assert.deepEqual(await page.evaluate(()=>window.menuCalls),[{id:'123',assistantOpen:false}]);
  assert.equal(await page.locator('#old-shortcut').evaluate(n=>getComputedStyle(n).visibility),'hidden');
  await page.locator('#old-shortcut').evaluate(n=>n.remove());await open();await root.locator('[data-shortcuts-open]').click();await page.waitForFunction(()=>window.menuCalls.length===2);
  checks.push('AppMenu opens existing Avada menu after assistant closes, with or without old opener');
  const geometry=[];
  for(const size of [{width:320,height:640},{width:390,height:844},{width:844,height:390},{width:1440,height:900},{width:3840,height:2160}]){
   await page.setViewportSize(size);
   for(const scale of [.5,1,2.2])for(const corner of ['bottom-right','bottom-left','top-right','top-left']){
    await root.evaluate((n,{scale,corner})=>{n.style.setProperty('--sa-scale-desktop',scale);n.style.setProperty('--sa-scale-mobile',scale);n.dataset.corner=corner},{scale,corner});
    await open();await page.waitForTimeout(45);
    const b=await bubble.boundingBox(),f=await figure.boundingBox();
    const within=r=>r.x>=-1&&r.y>=-1&&r.x+r.width<=size.width+1&&r.y+r.height<=size.height+1;
    assert.ok(within(b),`Bubble ${JSON.stringify({size,scale,corner,b})}`);
    assert.ok(within(f),`Figure ${JSON.stringify({size,scale,corner,f})}`);
    assert.ok(b.x+b.width<=f.x+1||f.x+f.width<=b.x+1||b.y+b.height<=f.y+1||f.y+f.height<=b.y+1,`Overlap ${JSON.stringify({size,scale,corner,b,f})}`);
    assert.ok(await figure.evaluate(n=>!!n.closest('dialog[open]')));
    assert.ok(await root.locator('.sa-body').evaluate(n=>n.scrollWidth<=n.clientWidth+1));
    geometry.push({size,scale,corner,bubble:b,figure:f});
    if(scale===1&&corner==='bottom-right'&&[390,1440].includes(size.width))await page.screenshot({path:`verification/phase-c/bubble-${size.width}.png`});
    await page.keyboard.press('Escape');
   }
  }
  checks.push('60 viewport/scale/corner combinations: figure above backdrop, bubble in viewport, no overlap or horizontal overflow');
  await page.setViewportSize({width:1440,height:900});await root.evaluate(n=>{n.dataset.corner='bottom-right';n.style.setProperty('--sa-scale-desktop',1)});await open();
  await root.locator('nav [data-go="rhythm"]').click();await root.locator('[data-beat-form]').waitFor();
  assert.ok(!requests.some(u=>u.startsWith('https://beat.salsanor.no/')),'No external widget before request');
  const form=root.locator('[data-beat-form]');await form.locator('[name="machine"]').selectOption('salsa');await form.locator('[name="instrument"]').selectOption('clave');await form.locator('[name="program"]').selectOption({label:'Rumba Clave'});
  await form.locator('[name="bpm"]').fill('90');await form.locator('button').click();
  const player=page.frameLocator('[data-beat-player] iframe:not([hidden])'),play=player.getByRole('button',{name:'Spill',exact:true});
  await play.waitFor({timeout:30000});assert.equal(audio.filter(x=>x.state==='source-start').length,0,'No audio autoplays');
  await play.click();await player.getByRole('button',{name:'Stopp',exact:true}).waitFor();await page.waitForTimeout(1100);
  assert.ok(audio.some(x=>x.state==='source-start'),'Real widget schedules audio');
  const AxeBuilder=require('@axe-core/playwright').default;
  const accessibility=await new AxeBuilder({page}).include('#salsanor-assistent').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
  await fs.writeFile('verification/0.7.0/beat-accessibility.json',JSON.stringify(accessibility,null,2)+'\n');
  assert.deepEqual(accessibility.violations.map(x=>({id:x.id,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary}))})),[],'Embedded Beat accessibility');
  await page.screenshot({path:'verification/phase-c/beat-playing.png'});
  await form.locator('button').click();await form.locator('button').click();await play.waitFor({timeout:30000});await page.waitForTimeout(600);assert.equal(await root.locator('[data-beat-player] iframe').count(),1);assert.ok(audio.some(x=>x.state==='closed'),'Replacing player closes old audio');await play.click();await player.getByRole('button',{name:'Stopp',exact:true}).waitFor();
  await player.getByRole('button',{name:'Stopp',exact:true}).press('Escape');
  await page.waitForTimeout(200);assert.equal(await root.locator('[data-beat-player] iframe').count(),0);assert.ok(audio.some(x=>x.state==='closed'),'AudioContext closed with panel');
  checks.push('Live SalsaNor Beat widget: validated Rumba program, 90 BPM, no autoplay, sound scheduled, Escape disposes audio');
  await open();await root.locator('nav [data-go="rhythm"]').click();await form.waitFor();
  await page.route('https://beat.salsanor.no/widget.js',route=>route.abort());await form.locator('button').click();
  await page.waitForFunction(()=>document.querySelector('[data-beat-status]').textContent.includes('kunne ikke'));
  assert.equal(await root.locator('[data-beat-player] iframe').count(),0);assert.ok(await root.getByRole('link',{name:'Åpne SalsaNor Beat',exact:true}).isVisible());checks.push('Widget failure removes player and keeps Beat fallback');
  assert.deepEqual(errors,[]);
  await fs.writeFile('verification/phase-c/browser-tests.json',JSON.stringify({passed:true,checks,geometry,audio,pageErrors:errors},null,2)+'\n');console.log(JSON.stringify({passed:true,checks:checks.length,geometry:geometry.length,audioStates:[...new Set(audio.map(x=>x.state))]}));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
