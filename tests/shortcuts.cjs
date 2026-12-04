const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises');
const origin=process.env.SALSA_PHASE_B_SITE||'http://127.0.0.1:9418';
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 const errors=[],checks=[];
 try{
  for(const viewport of [{width:1440,height:900},{width:390,height:844}]){
   const page=await browser.newPage({viewport,reducedMotion:'reduce'});page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
   await page.goto(origin);
   await page.evaluate(()=>{
    const style=document.createElement('style');style.textContent='.awb-off-canvas-wrap{display:none;position:fixed;inset:0;background:#0005;z-index:2147480000}.awb-off-canvas-wrap.awb-show{display:block}.awb-off-canvas{position:absolute;left:10px;top:10px;width:240px;height:300px;background:white;padding:15px}.awb-off-canvas-wrap.no-overlay{pointer-events:none;background:none}.no-overlay .awb-off-canvas{pointer-events:auto}';document.head.append(style);
    const menu=document.createElement('div');menu.className='awb-off-canvas-wrap overlay-disable-close';menu.dataset.id='123';menu.innerHTML='<section class="awb-off-canvas"><button id="inside-menu">Menypunkt</button></section>';document.body.append(menu);
    const unrelated=document.createElement('div');unrelated.className='awb-off-canvas-wrap';unrelated.dataset.id='999';unrelated.innerHTML='<section class="awb-off-canvas"><button>Annen meny</button></section>';document.body.append(unrelated);
    const outside=document.createElement('button');outside.id='outside-menu';outside.textContent='Sidehandling';outside.style='position:fixed;left:20px;top:400px';outside.onclick=()=>window.outsideClicks++;document.body.append(outside);
    window.outsideClicks=0;window.menuCalls=[];window.off_canvas_123={on_click:'yes',on_click_element:'.AppMenu'};window.off_canvas_999={on_click:'yes',on_click_element:'.DifferentMenu'};
    window.awbOffCanvas={
     open_off_canvas(id){document.querySelector(`[data-id="${id}"]`).classList.add('awb-show');window.menuCalls.push({kind:'open',id,help:document.querySelector('.sa-dialog').open})},
     close_off_canvas(id){const wrap=document.querySelector(`[data-id="${id}"]`),content=wrap.querySelector('.awb-off-canvas');window.menuCalls.push({kind:'close',id});content.classList.add('is-closing');setTimeout(()=>{wrap.classList.remove('awb-show');content.classList.remove('is-closing')},100)}
    };
    // Avada's own backdrop handler must not receive a second close for our click.
    menu.addEventListener('click',e=>{if(e.target===menu)window.awbOffCanvas.close_off_canvas('123')});
   });
   const root=page.locator('#salsanor-assistent'),launcher=root.locator('.sa-launcher'),dialog=root.locator('.sa-dialog'),menu=page.locator('[data-id="123"]');
   const originalLabel=await launcher.getAttribute('aria-label');
   const closeCount=()=>page.evaluate(()=>window.menuCalls.filter(c=>c.kind==='close'&&c.id==='123').length);
   const open=async()=>{await launcher.press('Enter');await dialog.waitFor();await root.locator('[data-shortcuts-open]').click();await menu.waitFor();await page.waitForFunction(()=>document.querySelector('#salsanor-assistent').classList.contains('sa-shortcuts-open'))};
   const closed=async()=>{await menu.waitFor({state:'hidden'});assert.equal(await dialog.isVisible(),false)};
   await open();assert.equal(await page.evaluate(()=>window.menuCalls[0].help),false);
   assert.equal(await launcher.getAttribute('aria-label'),'Lukk snarveier');
   assert.ok(await launcher.evaluate(n=>{const b=n.getBoundingClientRect();return n.contains(document.elementFromPoint(b.x+b.width/2,b.y+b.height/2))}),'Assistant above Avada overlay');
   await page.locator('#inside-menu').click();assert.equal(await closeCount(),0,'Inside click stays open');
   await page.mouse.click(20,600);await closed();assert.equal(await closeCount(),1,'Backdrop closes once, including native backdrop handler');
   assert.equal(await launcher.getAttribute('aria-label'),originalLabel);assert.equal(await root.getByRole('button',{name:'Hjelp',exact:true}).count(),1);
   await open();const before=await closeCount();await root.locator('[data-figure]').click();await closed();await page.waitForTimeout(450);assert.equal(await closeCount(),before+1);assert.equal(await dialog.isVisible(),false);assert.equal(await root.locator('.sa-orchestra-dialog').isVisible(),false,'No delayed figure click reopens another dialog');
   await launcher.click();await dialog.waitFor();await root.locator('[data-close]').click();
   // A menu opened by Avada itself must follow the same close behavior.
   await page.evaluate(()=>window.awbOffCanvas.open_off_canvas('123'));await menu.waitFor();await launcher.press('Enter');await closed();
   await open();await page.mouse.move(60,180);await page.mouse.down();await page.mouse.move(20,600);await page.mouse.up();assert.ok(await menu.isVisible(),'Dragging from inside does not dismiss');
   const c=await closeCount();await launcher.evaluate(n=>{n.click();n.click()});await closed();assert.equal(await closeCount(),c+1,'Animation prevents duplicate close');
   // Overlay-free menus: close without swallowing the underlying page action.
   await menu.evaluate(n=>n.classList.add('no-overlay'));await open();await page.locator('#outside-menu').click();await closed();assert.equal(await page.evaluate(()=>window.outsideClicks),1);
   // No blanket handling of unrelated off-canvas instances.
   await page.evaluate(()=>window.awbOffCanvas.open_off_canvas('999'));await page.mouse.click(20,600);assert.ok(await page.locator('[data-id="999"]').isVisible());assert.equal(await page.evaluate(()=>window.menuCalls.filter(c=>c.kind==='close'&&c.id==='999').length),0);
   checks.push({viewport,passed:['inside stays open','outside closes once','assistant closes without reopening help or orchestra','next assistant click opens help','keyboard close','externally opened AppMenu','drag guard','duplicate close guard','outside page action preserved','unrelated menu untouched','assistant above overlay']});
   await page.close();
  }
  assert.deepEqual(errors,[]);await fs.writeFile('verification/phase-c/shortcuts-tests.json',JSON.stringify({passed:true,checks,pageErrors:errors},null,2)+'\n');console.log(JSON.stringify({passed:true,viewports:checks.length,checksPerViewport:checks[0].passed.length,pageErrors:errors}));
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
