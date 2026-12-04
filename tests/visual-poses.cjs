// Deterministic visual review of actual runtime poses, including blink and gaze extremes.
const {chromium}=require('playwright');
const fs=require('node:fs/promises');const path=require('node:path');
const out=path.resolve(__dirname,'../../design/rive/verification/v1.5');
(async()=>{const b=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});const p=await b.newPage({viewport:{width:1800,height:1050}});const errors=[];p.on('pageerror',e=>errors.push(e.message));
try{
 await p.goto((process.env.SALSA_PREVIEW||'http://127.0.0.1:9417')+'/design/rive/preview/');await p.waitForFunction(()=>Object.keys(window.rigs??{}).length===4);
 await p.evaluate(async()=>{
  Object.values(rigs).forEach(r=>r.cleanup());
  const {Rive,Layout,Fit,Alignment,RuntimeLoader}=await import('/salsanor-assistent/assets/rive/runtime.js');const buffer=await(await fetch('/salsanor-assistent/assets/rive/SalsaNor-Assistants.riv')).arrayBuffer();
  document.body.innerHTML='<h1>SalsaNor · kontroll av animasjonsposisjoner</h1><p id="pose"></p><main></main>';
  const style=document.createElement('style');style.textContent='canvas{height:800px}';document.head.append(style);
  window.pose=async function(animation,frame,x=0,y=0,season=''){
   Object.values(rigs).forEach(r=>r.cleanup());window.rigs={};document.querySelector('main').replaceChildren();
   document.querySelector('#pose').textContent=`${animation} · frame ${frame} · blikk (${x}, ${y}) ${season}`;
   await Promise.all(['Guiro','Sving','Conga','Campana'].map(name=>new Promise((resolve,reject)=>{
    const article=document.createElement('article');article.innerHTML=`<h2>${name}</h2><canvas></canvas>`;document.querySelector('main').append(article);const canvas=article.querySelector('canvas');
    const r=new Rive({buffer,canvas,artboard:name,stateMachines:'Assistant',autoplay:false,autoBind:true,shouldDisableRiveListeners:true,enableRiveAssetCDN:false,layout:new Layout({fit:Fit.Contain,alignment:Alignment.Center}),onLoadError:reject,onLoad:()=>{
     rigs[name]=r;r.resizeDrawingSurfaceToCanvas(1);r.viewModelInstance.number('lookX').value=x;r.viewModelInstance.number('lookY').value=y;
     for(const prop of ['propSpring','propSummer','propAutumn','propChristmas'])r.viewModelInstance.number(prop).value=prop===season?100:0;
     setTimeout(()=>{
      r.stop();
      if(!r.animationNames.includes(animation))throw Error(`${name}: missing exported timeline ${animation}`);
      const instance=new r.runtime.LinearAnimationInstance(r.artboard.animationByName(animation),r.artboard);
      instance.advance(frame/60);instance.apply(1);r.artboard.advance(0);r.drawFrame();instance.delete();resolve();
     },0);
    }});
   })));
  };
 });
 await fs.mkdir(out,{recursive:true});
 for(const [label,animation,frame,x,y,season] of [
  ['rest','Idle',0,0,0,''],['gaze-left-up','Idle',0,-4,-2,''],['gaze-right-down','Idle',0,4,2,''],['blink','Idle',163,0,0,''],['wave-30','Wave',30,0,0,''],['wave-60','Wave',60,0,0,''],['wave-90','Wave',90,0,0,''],['play-0','Play',0,0,0,''],['play-12','Play',12,0,0,''],['play-30','Play',30,0,0,''],['summer','Idle',0,0,0,'propSummer'],['christmas','Idle',0,0,0,'propChristmas']]){
   await p.evaluate(args=>pose(...args),[animation,frame,x,y,season]);await p.waitForTimeout(100);await p.screenshot({path:path.join(out,`runtime-${label}.png`)});
 }
 if(errors.length)throw Error(errors.join('\n'));console.log('12 deterministic runtime pose sheets captured without browser errors');
}finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1});
