const {chromium}=require('playwright'),{default:AxeBuilder}=require('@axe-core/playwright'),assert=require('node:assert/strict'),fs=require('node:fs/promises');
const base='http://127.0.0.1:9421',out='verification/0.8.2';
(async()=>{const b=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});const errors=[],checks=[];try{
 const context=await b.newContext({viewport:{width:900,height:700}}),p=await context.newPage();p.on('pageerror',e=>errors.push(e.message));
 async function setup({selector='.AppMenu',config='.AppMenu',opener='',native=false,delay=0,duplicate=false,secondConfig='',disabled=false}={}){
  await p.route('**/shortcut-fixture',r=>r.fulfill({contentType:'text/html',body:'<!doctype html><html lang="en"><head><title>Shortcut test</title><style>.awb-off-canvas-wrap{display:none;position:fixed;inset:0;background:#ddd}.awb-show{display:block}.awb-off-canvas{padding:30px}.sa-replaced-shortcut{display:none}</style></head><body><main><h1>Assistant</h1><div id="outside"></div><div id="assistant"><button class="sa-launcher" aria-label="Help" aria-haspopup="dialog" aria-controls="help" aria-expanded="false">Help</button><dialog class="sa-dialog" id="help" aria-label="Help"><button type="button" data-shortcuts-open>Show shortcuts</button><p data-shortcuts-status role="status"></p></dialog></div></main></body></html>'}));
  await p.goto(base+'/shortcut-fixture');
  await p.evaluate(async opts=>{
   const panel=document.querySelector('#assistant'),button=panel.querySelector('[data-shortcuts-open]'),dialog=panel.querySelector('dialog'),launcher=panel.querySelector('.sa-launcher');
   panel.dataset.shortcutsEnabled=String(!opts.disabled);panel.dataset.shortcutsSelector=opts.selector;panel.dataset.shortcutsReplace='true';panel.dataset.strings=JSON.stringify({shortcutsUnavailable:'The shortcut menu could not be opened on this page.',closeShortcuts:'Close shortcuts'});button.hidden=true;
   if(opts.selector==='.AppMenu')button.className='AppMenu';
   window.calls=[];window.targetClicks=[];window.openHelp=()=>{if(!dialog.open)dialog.showModal();launcher.setAttribute('aria-expanded','true');panel.dispatchEvent(new CustomEvent('panel_opened'));};window.closeHelp=()=>{dialog.close();launcher.setAttribute('aria-expanded','false');launcher.focus();};launcher.onclick=openHelp;
   window.addMenu=(id,configured)=>{const wrap=document.createElement('div');wrap.className='awb-off-canvas-wrap';wrap.dataset.id=id;wrap.innerHTML='<section class="awb-off-canvas" role="dialog" aria-label="Shortcuts"><button>Menu item</button></section>';document.body.append(wrap);if(configured)window['off_canvas_'+id]={on_click:'yes',on_click_element:configured};return wrap;};
   if(!opts.delay)addMenu('123',opts.config);if(opts.secondConfig)addMenu('999',opts.secondConfig);
   window.awbOffCanvas={open_off_canvas(id){calls.push({id,helpOpen:dialog.open});document.querySelector(`.awb-off-canvas-wrap[data-id="${id}"]`).classList.add('awb-show');},close_off_canvas(id){document.querySelector(`.awb-off-canvas-wrap[data-id="${id}"]`).classList.remove('awb-show');}};
   if(opts.opener){document.querySelector('#outside').innerHTML=opts.opener;for(const n of document.querySelectorAll('#outside button'))n.onclick=()=>{targetClicks.push(n.id);awbOffCanvas.open_off_canvas('123');};}
   // Register before our module, as Avada does with the server-rendered button.
   if(opts.native)button.addEventListener('click',()=>{if(opts.delay)setTimeout(()=>{addMenu('123',null);awbOffCanvas.open_off_canvas('123');},opts.delay);else awbOffCanvas.open_off_canvas('123');});
   if(opts.delay&&!opts.native)button.addEventListener('click',()=>setTimeout(()=>addMenu('123',opts.config),opts.delay));
   const {connectShortcuts}=await import('/salsanor-assistent/assets/shortcuts.js?test='+Math.random());connectShortcuts(panel,closeHelp,openHelp);openHelp();
  },{selector,config,opener,native,delay,duplicate,secondConfig,disabled});
 }
 async function clickAndAssert(label,id='123'){
  await p.locator('[data-shortcuts-open]').click();await p.waitForSelector(`.awb-off-canvas-wrap.awb-show[data-id="${id}"]`);await p.waitForTimeout(40);
  assert.equal(await p.locator('dialog').isVisible(),false);assert.deepEqual(await p.evaluate(()=>calls),[{id,helpOpen:false}]);assert.equal(await p.locator('[data-shortcuts-status]').textContent(),'');
  assert.equal(await p.locator('[data-shortcuts-open]').getAttribute('aria-expanded'),'true');assert.equal(await p.locator('.sa-launcher').getAttribute('aria-controls'),await p.locator(`[data-id="${id}"]`).getAttribute('id'));
  await p.locator('.sa-launcher').evaluate(n=>n.click());assert.equal(await p.locator('.awb-show').count(),0);assert.equal(await p.locator('.sa-launcher').getAttribute('aria-controls'),'help');checks.push(label);
 }
 await setup();await clickAndAssert('class selector opens Avada without a separate button');
 await setup({selector:' AppMenu ',config:' .AppMenu, .OtherTrigger '});await clickAndAssert('legacy name, whitespace and Avada selector lists');
 await setup({selector:'#MobileMenu',config:'#MobileMenu'});await clickAndAssert('ID selector works without an existing button');
 await setup({selector:'.HeaderMenu',config:'.HeaderMenu',secondConfig:'#HeaderMenu'});await clickAndAssert('explicit class does not accidentally select an ID-triggered menu');
 await setup({native:true});await clickAndAssert('native handler plus discovered API opens exactly once');
 await setup({native:true,config:null});await clickAndAssert('native CSS trigger works without discoverable config');await p.waitForTimeout(1600);assert.equal(await p.locator('dialog').isVisible(),false);
 await setup({native:true,config:null,delay:200});await clickAndAssert('late native menu is detected without a false error');
 await setup({delay:200});await clickAndAssert('deferred configuration completes the original click once');
 await setup({selector:'.header [data-menu="app"]',config:null,opener:'<div class="header"><button id="desktop" data-menu="app">Open</button><button id="mobile" data-menu="app" hidden>Open</button></div>'});await clickAndAssert('complex selector clicks exactly one desktop/mobile opener');assert.deepEqual(await p.evaluate(()=>targetClicks),['desktop']);
 await setup({config:null});await p.locator('[data-shortcuts-open]').click();await p.waitForFunction(()=>document.querySelector('dialog').open&&document.querySelector('[data-shortcuts-status]').textContent.length>0);assert(await p.locator('[data-shortcuts-open]').evaluate(n=>n===document.activeElement));checks.push('missing menu restores help and announces failure with focus retained');
 const axe=await new AxeBuilder({page:p}).include('#assistant').analyze();assert.deepEqual(axe.violations,[]);checks.push('axe: no accessibility violations');
 await setup({selector:'[',config:null});await p.locator('[data-shortcuts-open]').click();assert(await p.locator('dialog').isVisible());assert.equal(await p.evaluate(()=>calls.length),0);checks.push('invalid saved selector fails without exceptions');
 await setup({secondConfig:'.AppMenu',native:true});await p.locator('[data-shortcuts-open]').click();assert.equal(await p.evaluate(()=>calls.length),0);checks.push('ambiguous trigger does not open unrelated menus');
 await setup({disabled:true});assert.equal(await p.locator('[data-shortcuts-open]').isVisible(),false);checks.push('setting can disable the button');
 assert.deepEqual(errors,[]);await fs.writeFile(out+'/shortcut-selector-tests.json',JSON.stringify({passed:true,checks,pageErrors:errors},null,2));console.log(checks.join('\n'));
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1});
