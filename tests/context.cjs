// Isolated browser contract test. No external pages or production data.
const { chromium } = require('playwright');
const assert = require('node:assert/strict'), fs = require('node:fs/promises'), http = require('node:http');
const path = require('node:path');
const out = path.resolve('verification/context');
const script = path.resolve(__dirname, '../assets/context.js');
const html = `<!doctype html><html lang="nb"><meta charset="utf-8"><title>Context fixture</title>
<main><h1>Public context fixture</h1><input value="synthetic-secret@example.org">
<div id="panel" lang="nb" data-site-lang="nb" data-context-url="/api/context"></div></main>
<script type="module">import {connectPageContext} from '/context.js';
window.transitions=[];window.restored=false;addEventListener('pageshow',e=>window.restored=e.persisted);
const panel=document.getElementById('panel');panel.addEventListener('assistant_context_changed',e=>transitions.push(e.detail));
window.api=connectPageContext(panel);</script></html>`;
function model(body) {
    const url = new URL(body.url), group = Number(url.pathname.split('/').pop()), course = url.pathname.startsWith('/course/');
    return {schema:1,type:course?'course':'article',language:body.lang,site_language:body.lang,source:'automatic',now:1000,expires_at:1300,
        reference:course?{source:'reginor',period_id:20,group_id:group}:{source:'wordpress',post_id:1},page:{id:1,title:url.pathname,url:body.url,post_type:'page'}};
}
(async()=>{
    await fs.mkdir(out,{recursive:true});
    const server=http.createServer(async(req,res)=>{
        if(req.url==='/context.js'){res.setHeader('Content-Type','text/javascript');return res.end(await fs.readFile(script));}
        if(req.url==='/api/context'){let body='';for await(const chunk of req)body+=chunk;res.setHeader('Content-Type','application/json');res.setHeader('Cache-Control','no-store');return res.end(JSON.stringify(model(JSON.parse(body))));}
        res.setHeader('Content-Type','text/html');res.setHeader('Cache-Control','public, max-age=60');res.end(html);
    });
    await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));const base='http://127.0.0.1:'+server.address().port;
    const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true,ignoreDefaultArgs:['--disable-back-forward-cache']});
    const checks=[],errors=[],requests=[];let mode='normal',held;
    try {
        const page=await browser.newPage();page.on('pageerror',e=>errors.push(e.message));await page.clock.install();
        await page.route('**/api/context',async route=>{
            const request=route.request(),body=request.postDataJSON();requests.push(body);
            assert.equal(request.method(),'POST');assert.deepEqual(Object.keys(body).sort(),['lang','url']);
            const data=model(body);
            if(mode==='hold'){held={route,data};return;}
            if(mode==='error')return route.fulfill({status:503,json:{error:'offline'}});
            if(mode==='expired')data.expires_at=data.now;
            if(mode==='wrong-language')data.language='en';
            if(mode==='short')data.expires_at=data.now+2;
            await route.fulfill({json:data});
        });
        const current=()=>page.evaluate(()=>api.current());
        const ready=async(type='course')=>page.waitForFunction(type=>window.api?.current().type===type,type);
        await page.goto(base+'/course/101?utm_source=private&gclid=private#private');await ready();
        assert.equal((await current()).reference.group_id,101);assert.equal(requests[0].url,base+'/course/101');
        assert.equal(JSON.stringify(requests).includes('private'),false);checks.push('Only allowlisted URL and language sent; tracking, fragment and form values absent');
        assert.equal(await page.evaluate(()=>Object.isFrozen(api)&&Object.isFrozen(api.current())&&Object.isFrozen(api.current().reference)),true);checks.push('Immutable public context');
        await page.evaluate(()=>history.pushState({},'', '/course/202'));
        assert.equal((await current()).type,'unknown');await page.clock.runFor(1001);await ready();assert.equal((await current()).reference.group_id,202);checks.push('pushState clears identity synchronously and refreshes');
        mode='hold';await page.evaluate(()=>{const original=fetch;window.fetch=(url,options)=>original(url,{...options,signal:undefined});history.replaceState({},'', '/course/303');dispatchEvent(new PopStateEvent('popstate'));});
        await page.waitForFunction(()=>api.current().type==='unknown');await page.waitForTimeout(100);
        assert.ok(held);mode='normal';await page.evaluate(()=>{history.replaceState({},'', '/course/404');dispatchEvent(new PopStateEvent('popstate'));});await ready();
        await held.route.fulfill({json:held.data});await page.waitForTimeout(100);assert.equal((await current()).reference.group_id,404);
        assert.equal(await page.evaluate(()=>transitions.some(x=>x.reference?.group_id===303)),false);checks.push('Out-of-order response cannot restore old course, even when fetch ignores abort');
        await page.evaluate(()=>{const p=document.getElementById('panel');p.lang='es';p.dataset.siteLang='es';});await page.waitForFunction(()=>api.current().language==='es'&&api.current().type==='course');checks.push('Language mutation invalidates and resolves');
        for(const bad of ['?s=synthetic-secret','?rnl_course[]=101','?rnl_course=101&rnl_course=202','?preview=1']){
            const count=requests.length;await page.evaluate(bad=>{history.replaceState({},'', '/course/404'+bad);dispatchEvent(new PopStateEvent('popstate'));},bad);
            assert.equal((await current()).type,'unknown');await page.clock.runFor(1100);assert.equal(requests.length,count);
        }checks.push('Unsupported, duplicate, array and preview selectors do not transmit');
        await page.evaluate(()=>history.replaceState({},'', '/course/505'));await page.evaluate(()=>api.refresh());await ready();
        for(mode of ['error','expired','wrong-language']){await page.evaluate(()=>api.refresh());assert.equal((await current()).type,'unknown');}
        checks.push('Source error, expired response and language mismatch clear context');
        mode='short';await page.evaluate(()=>api.refresh());await ready();mode='hold';await page.clock.runFor(2100);assert.equal((await current()).type,'unknown');checks.push('Expiration invalidates before pending replacement');
        mode='normal';await page.evaluate(()=>api.refresh());await ready();
        mode='hold';await page.evaluate(()=>{window.refreshFinished=false;void api.refresh().then(()=>window.refreshFinished=true);});await page.clock.runFor(11000);
        assert.equal(await page.evaluate(()=>window.refreshFinished),true,'A stalled request must settle instead of blocking retries forever');
        const stalledCount=requests.length;mode='normal';await page.clock.runFor(31000);await ready();assert.ok(requests.length>stalledCount);checks.push('Stalled request times out and retries automatically');
        await page.evaluate(()=>dispatchEvent(new PageTransitionEvent('pagehide',{persisted:true})));assert.equal((await current()).type,'unknown');
        await page.evaluate(()=>dispatchEvent(new PageTransitionEvent('pageshow',{persisted:true})));await ready();checks.push('Synthetic bfcache lifecycle clears and revalidates');
        await page.evaluate(()=>{Object.defineProperty(document,'hidden',{configurable:true,value:true});document.dispatchEvent(new Event('visibilitychange'));});assert.equal((await current()).type,'unknown');
        await page.evaluate(()=>{Object.defineProperty(document,'hidden',{configurable:true,value:false});document.dispatchEvent(new Event('visibilitychange'));});await ready();checks.push('Hidden tab clears context; return revalidates');
        await page.evaluate(()=>document.getElementById('panel').dispatchEvent(new CustomEvent('assistant_disabled')));const count=requests.length;
        await page.evaluate(()=>history.pushState({},'', '/course/999'));await page.clock.runFor(2000);assert.equal(requests.length,count);assert.equal((await current()).type,'unknown');checks.push('Deactivation disposes timers, observers and pending state');
        await page.evaluate(async()=>{const {connectPageContext}=await import('/context.js');if(connectPageContext(document.createElement('div'))!==undefined)throw Error('Missing endpoint');});checks.push('Missing endpoint is a no-op');
        // Real document navigation, separate from the synthetic lifecycle test above.
        const navigation=await browser.newPage();await navigation.goto(base+'/course/111');await navigation.waitForFunction(()=>api?.current().reference?.group_id===111);
        await navigation.goto(base+'/course/222');await navigation.waitForFunction(()=>api?.current().reference?.group_id===222);
        await navigation.evaluate(()=>history.back());await navigation.waitForFunction(()=>api?.current().reference?.group_id===111);const backRestored=await navigation.evaluate(()=>window.restored);
        await navigation.evaluate(()=>history.forward());await navigation.waitForFunction(()=>api?.current().reference?.group_id===222);checks.push('Actual browser back/forward returns the correct identity');
        assert.deepEqual(errors,[]);const report={passed:true,checks,pageErrors:errors,actualBackUsedBFCache:backRestored,bfcacheLifecycleAlsoTestedSynthetically:true};
        await fs.writeFile(out+'/browser.json',JSON.stringify(report,null,2)+'\n');console.log(JSON.stringify(report));
    } finally {await browser.close();await new Promise(resolve=>server.close(resolve));}
})().catch(e=>{console.error(e);process.exitCode=1;});
