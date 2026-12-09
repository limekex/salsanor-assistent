const {chromium}=require('playwright'),fs=require('node:fs/promises'),path=require('node:path');
(async()=>{
 const source=await fs.readFile(path.join(__dirname,'../assets/insights.js'),'utf8');
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
 try {
  const page=await browser.newPage();
  await page.route('http://insights.test/**',r=>r.fulfill(r.request().url().endsWith('/insights.js')?{contentType:'text/javascript',body:source}:{contentType:'text/html',body:'<!doctype html><html lang="nb"><body><div id="panel" lang="nb" data-search-statistics="true" data-insights-url="/measure"><dialog class="sa-dialog" open><div class="sa-panel"><section data-view="faq"><h2 tabindex="-1">Answer</h2><div id="answer">Current facts</div></section><button data-page-toggle data-sa-action="context">Use page context</button><div class="sa-panel-footer"><button data-orchestra-open>Note</button></div></div></dialog></div></body></html>'}));
  await page.goto('http://insights.test/');
  const report=await page.evaluate(async()=>{
   const {connectInsights}=await import('/insights.js'),panel=document.querySelector('#panel'),target=document.querySelector('#answer');
   const checks=[],calls=[];window.fetch=async(url,options)=>{const b=JSON.parse(options.body);calls.push(b);return {ok:true,json:async()=>({accepted:true,measurement:{schema:1,event:b.event,value:b.value,language:'nb',page_type:'article'}})};};
   panel.salsanorContext={request:()=>({url:location.href,lang:'nb'})};
   const api=connectInsights(panel,{strings:{rateAnswer:'Var dette nyttig?',helpful:'Nyttig',unhelpful:'Ikke nyttig',ratingSaved:'Takk',ratingUnavailable:'Kunne ikke lagres'}});
   api.beginView('faq');api.answer(target,'answer-1');panel.querySelector('[data-rating="helpful"]').focus();api.clearAnswer();
   checks.push({name:'Removing an expired rating preserves focus in the dialog',passed:panel.querySelector('.sa-dialog').contains(document.activeElement)});
   panel.querySelector('[data-page-toggle]').click();await new Promise(resolve=>setTimeout(resolve,0));
   checks.push({name:'Returning to page context is not counted as whole-site search',passed:calls.at(-1)?.value==='context'});
   api.answer(target,'answer-2');panel.querySelector('[data-rating="helpful"]').click();panel.querySelector('[data-rating="unhelpful"]').click();await new Promise(resolve=>setTimeout(resolve,0));
   checks.push({name:'A pending vote cannot be counted twice',passed:calls.filter(x=>x.event==='answer_rated').length===1});
   checks.push({name:'Thanks replaces caption and icons',passed:!panel.querySelector('.sa-rating-caption')&&!panel.querySelector('[data-rating]')&&panel.querySelector('[role="status"]').textContent==='Takk'});
   return {passed:checks.every(x=>x.passed),checks};
  });
  await fs.writeFile(path.join(__dirname,'../../verification/insights/review-browser.json'),JSON.stringify(report,null,2)+'\n');console.log(JSON.stringify(report));if(!report.passed)process.exitCode=1;
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
