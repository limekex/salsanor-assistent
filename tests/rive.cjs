/* Local browser integration: real Rive export and production mascot adapter. */
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const path = require('node:path');
const http = require('node:http');
const { chromium } = require('playwright');
const root = path.resolve(__dirname, '../..');
const verification = path.join(root, 'design/rive/verification');
const names = ['Guiro', 'Sving', 'Conga', 'Campana'];
const props = ['propSpring', 'propSummer', 'propAutumn', 'propChristmas', 'propHalloween', 'propNewYear', 'propEaster', 'propWinter', 'propCongress', 'propNationalDay'];
const fixture = `<!doctype html><link rel="icon" href="data:,"><link rel="stylesheet" href="/salsanor-assistent/assets/panel.css">
<style>body{background:#faf5ec;font-family:system-ui;padding:40px}.sa .sa-figure{width:220px;height:300px}</style>
<div class="sa" data-appearance="/appearance"><span class="sa-figure" data-figure="Guiro" data-season="" data-animate-label="Animer assistenten"><img data-mascot-still src="/salsanor-assistent/assets/figures/SalsaNor-Guiro-A-pose.png"><img data-mascot-prop hidden alt=""></span><button data-mascot-sound hidden>Sound</button></div>
<script type="module">import {connectMascot} from '/salsanor-assistent/assets/mascot.js';window.panel=document.querySelector('.sa');connectMascot(panel);window.emit=(type,detail={})=>panel.dispatchEvent(new CustomEvent(type,{detail}));</script>`;
let appearance = {figure:'Guiro',season:'',now:1,expires_at:null};
const mime={'.css':'text/css','.html':'text/html','.js':'text/javascript','.svg':'image/svg+xml','.png':'image/png','.wasm':'application/wasm','.riv':'application/octet-stream'};
const server=http.createServer(async(req,res)=>{
  try {
    const pathname=decodeURIComponent(new URL(req.url,'http://local').pathname);
    if(pathname==='/fixture'){res.setHeader('Content-Type','text/html');return res.end(fixture);}
    if(pathname==='/appearance'){res.setHeader('Content-Type','application/json');res.setHeader('Cache-Control','no-store');return res.end(JSON.stringify(appearance));}
    const file=path.resolve(root,'.'+pathname+(pathname.endsWith('/')?'index.html':''));
    if(!file.startsWith(root+path.sep))throw Error('Path');
    res.setHeader('Content-Type',mime[path.extname(file)]??'application/octet-stream');res.end(await fs.readFile(file));
  }catch{res.statusCode=404;res.end('Not found');}
});
(async()=>{
 await new Promise(r=>server.listen(0,'127.0.0.1',r));const url=`http://127.0.0.1:${server.address().port}`;
 const executablePath=process.env.CHROMIUM || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
 const browser=await chromium.launch({executablePath,headless:true});const page=await browser.newPage({viewport:{width:1440,height:850}});const errors=[], external=[], consoleErrors=[];
 page.on('console',m=>{if(m.type()==='error')consoleErrors.push(m.text());});page.on('pageerror',e=>errors.push(e.message));page.on('request',r=>{if(!r.url().startsWith(url)&&!r.url().startsWith('data:'))external.push(r.url());});
 await fs.mkdir(verification,{recursive:true});
 try{
  await page.goto(url+'/design/rive/preview/');await page.waitForFunction(()=>Object.keys(window.rigs??{}).length===4);
  const contract=await page.evaluate(()=>Object.fromEntries(Object.entries(rigs).map(([n,r])=>[n,{artboards:r.contents.artboards.map(a=>a.name),properties:r.viewModelInstance.properties,stateMachines:r.stateMachineNames}])));
  for(const n of names){assert(contract[n].stateMachines.includes('Assistant'));for(const p of ['lookX','lookY','wave','spin','playing',...props])assert(contract[n].properties.some(v=>v.name===p),`${n} ${p}`);}
  await page.locator('#native').check();
  for(let i=0;i<names.length;i++){
   const box=await page.locator('canvas').nth(i).boundingBox();const results=[];
   // Fit.Contain adds side margins around Guiro's taller artboard. Move inside
   // the rendered artboard, where native Rive pointer events are delivered.
   const [artWidth,artHeight]=names[i]==='Guiro'?[560,940]:[720,760];
   const fit=Math.min(box.width/artWidth,box.height/artHeight),drawWidth=artWidth*fit;
   for(const x of [.1,.9]){await page.mouse.move(box.x+(box.width-drawWidth)/2+drawWidth*x,box.y+box.height*.5);await page.waitForTimeout(60);results.push(await page.evaluate(n=>rigs[n].viewModelInstance.number('lookX').value,names[i]));}
   assert(results[0]<0&&results[1]>0,`${names[i]} native pointer reaches left and right: ${results}`);
   await page.mouse.move(0,0);await page.waitForTimeout(60);assert.equal(await page.evaluate(n=>rigs[n].viewModelInstance.number('lookX').value,names[i]),0);
  }
  await page.screenshot({path:path.join(verification,'browser-rest.png')});
  await page.evaluate(()=>{window.clicked={};for(const [n,r] of Object.entries(rigs)){clicked[n]=0;r.viewModelInstance.trigger('spin').on(()=>clicked[n]++);}});
  for(let i=0;i<names.length;i++){const box=await page.locator('canvas').nth(i).boundingBox();await page.mouse.click(box.x+box.width*.48,box.y+box.height*.51);}
  await page.waitForTimeout(1800);assert(await page.evaluate(()=>Object.values(clicked).every(n=>n===1)),'Native Rive click fires pirouette on every figure');
  await page.evaluate(()=>Object.values(rigs).forEach(r=>r.viewModelInstance.trigger('wave').trigger()));await page.waitForTimeout(700);await page.screenshot({path:path.join(verification,'browser-wave.png')});await page.waitForTimeout(1800);
  await page.evaluate(()=>Object.values(rigs).forEach(r=>r.viewModelInstance.boolean('playing').value=true));await page.waitForTimeout(500);await page.screenshot({path:path.join(verification,'browser-play.png')});
  await page.evaluate(()=>Object.values(rigs).forEach(r=>r.viewModelInstance.boolean('playing').value=false));await page.waitForTimeout(350);
  await page.evaluate(()=>Object.values(rigs).forEach(r=>r.viewModelInstance.trigger('spin').trigger()));await page.waitForTimeout(500);await page.screenshot({path:path.join(verification,'browser-spin.png')});await page.waitForTimeout(1700);
  for(const prop of props){await page.locator('#season').selectOption(prop);await page.waitForTimeout(100);assert(await page.evaluate(p=>Object.values(rigs).every(r=>r.viewModelInstance.number(p).value===100),prop));await page.screenshot({path:path.join(verification,`browser-${prop}.png`)});}
  // Real production adapter lifecycle and server-led selection, including cached markup.
  await page.goto(url+'/fixture');await page.waitForSelector('[data-animated="true"]');assert.equal(await page.locator('canvas').count(),1);
  await page.evaluate(()=>emit('panel_opened'));assert.equal(await page.locator('[data-figure]').getAttribute('role'),'button');await page.locator('[data-figure]').press('Enter');
  await page.evaluate(()=>{emit('rhythm_started');emit('panel_closed')});assert.equal(await page.locator('canvas').count(),1);assert.equal(await page.locator('[data-figure]').getAttribute('role'),null);
  for(const figure of [...names,'Piano','Kontrabass','Timbales','Bongos','Maracas','Mikrofon']){appearance={figure,season:'christmas',now:1,expires_at:null};await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow')));await page.waitForFunction(n=>document.querySelector('[data-figure]').dataset.figure===n&&document.querySelector('[data-figure]').dataset.season==='christmas'&&document.querySelector('[data-animated="true"]'),figure);assert.equal(await page.locator('canvas').count(),1);}
  await page.emulateMedia({reducedMotion:'reduce'});await page.waitForFunction(()=>!document.querySelector('canvas'));assert.equal(await page.locator('[data-mascot-still]').evaluate(e=>getComputedStyle(e).visibility),'hidden');assert(await page.locator('[data-mascot-prop]').isVisible());await page.waitForFunction(()=>document.querySelector('[data-mascot-prop]').naturalWidth>0);
  await page.screenshot({path:path.join(verification,'plugin-reduced-motion.png')});
  await page.emulateMedia({reducedMotion:'no-preference'});await page.waitForSelector('[data-animated="true"]');
  await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pagehide')));assert.equal(await page.locator('canvas').count(),0);
  await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow')));await page.waitForSelector('[data-animated="true"]');assert.equal(await page.locator('canvas').count(),1);
  // An already open page changes accessories exactly at the server's boundary.
  appearance={figure:'Conga',season:'summer',now:100,expires_at:101};await page.evaluate(()=>window.dispatchEvent(new PageTransitionEvent('pageshow')));await page.waitForFunction(()=>document.querySelector('[data-figure]').dataset.season==='summer');appearance={figure:'Conga',season:'',now:101,expires_at:null};await page.waitForFunction(()=>document.querySelector('[data-figure]').dataset.season==='');assert.equal(await page.locator('[data-mascot-prop]').isVisible(),false);
  assert.deepEqual(consoleErrors,[]);assert.equal((await page.locator('[data-figure]').boundingBox()).width,220);
  await page.route('**/*.riv*',route=>route.abort());await page.reload();await page.waitForFunction(()=>window.emit);await page.waitForTimeout(1500);assert.equal(await page.locator('canvas').count(),0);assert(await page.locator('[data-mascot-still]').isVisible());
  assert.deepEqual(errors,[]);assert.deepEqual(external,[]);
  await fs.writeFile(path.join(verification,'browser-tests.json'),JSON.stringify({passed:true,contract,checks:['four artboards load','fifteen viewmodel properties','native gaze left/right/reset','native canvas click triggers one spin','wave/play/spin rendered','ten seasonal props rendered','production adapter mounts','portrait keyboard click','panel close preserves idle','all ten figures selectable through production adapter','reduced motion and static props','pagehide cleanup and pageshow restart','live season boundary','failed Rive load fallback','no external requests','no page errors']},null,2));
  console.log('Rive browser checks passed, including all ten production assistant choices.');
 }finally{await browser.close();server.close();}
})().catch(e=>{console.error(e);server.close();process.exitCode=1;});
