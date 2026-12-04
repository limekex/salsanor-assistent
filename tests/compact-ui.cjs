// Requires the disposable phase-B WordPress fixture; no production requests.
const { chromium } = require('playwright');
const AxeBuilder = require('@axe-core/playwright').default;
const assert = require('node:assert/strict'), fs = require('node:fs/promises');
const origin = process.env.SALSA_PHASE_B_SITE || 'http://127.0.0.1:9418', out = 'verification/0.8.7';
const endpoint = url => new URL(url).searchParams.get('rest_route') || new URL(url).pathname;
(async () => {
    await fs.mkdir(out, { recursive: true });
    const courses = JSON.parse(await fs.readFile('verification/0.7.1/course-responses.json', 'utf8'));
    const results = JSON.parse(await fs.readFile('verification/0.7.0/next-course-responses.json', 'utf8'));
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
    const errors = [], checks = [], audits = [];
    const eventData = { categories: [], more: false, items: [
        {title: 'Salsa concert', action: 'See event', url: 'https://example.org/concert/1', start: '2027-01-04T18:00:00+01:00', end: '2027-01-04T20:00:00+01:00', timezone: 'Europe/Oslo', venue: 'Sentralen', city: 'Oslo'},
        {title: 'Overnight concert', action: 'See event', url: 'https://example.org/concert/2', start: '2027-01-04T23:00:00+01:00', end: '2027-01-05T01:00:00+01:00', timezone: 'Europe/Oslo', cancelled: true},
        {title: 'Festival', action: 'See event', url: 'https://example.org/concert/3', all_day: true, start_date: '2027-01-04', last_date: '2027-01-06', timezone: 'Europe/Oslo'},
    ] };
    try {
        for (const lang of ['nb', 'en', 'es']) for (const [width, zoom] of [[320, 1], [390, 1], [1024, 1], [640, 2]]) {
            const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
            const page = await context.newPage(); page.setDefaultTimeout(10000); page.on('pageerror', e => errors.push(e.message));
            await page.route(u => endpoint(u.href).endsWith('/courses'), r => r.fulfill({json: courses[lang]['true']}));
            await page.route(u => endpoint(u.href).endsWith('/events'), r => r.fulfill({json: eventData}));
            await page.goto(origin + '/?sa_lang=' + lang);
            if (zoom === 2) await page.addStyleTag({content:'html { font-size: 200% !important; }'});
            const root = page.locator('#salsanor-assistent'); await root.locator('.sa-launcher').press('Enter');
            const menu = root.locator('[data-shortcuts-open]'), close = root.locator('[data-close]');
            assert.equal(await menu.evaluate(n => n.nextElementSibling.hasAttribute('data-close')), true);
            assert.equal((await menu.textContent()).trim(), ''); assert.ok(await menu.getAttribute('aria-label'));
            const m = await menu.boundingBox(), c = await close.boundingBox(); assert.ok(m.x + m.width <= c.x && m.width >= 44 && m.height >= 44);
            await root.locator('nav [data-go="courses"]').click(); await root.locator('[data-cards] article').first().waitFor();
            const info = root.locator('[data-sorting-help]'), help = root.locator('#sa-ongoing-help');
            assert.equal(await help.isVisible(), false); await info.focus(); await page.keyboard.press('Enter'); assert.equal(await help.isVisible(), true);
            assert.equal(await info.getAttribute('aria-expanded'), 'true');
            if(lang==='nb' && width===390) await page.screenshot({path:out+'/sorting-popover.png'});
            const h = await help.boundingBox(); assert.ok(h.x >= 0 && h.x+h.width <= width+1);
            await page.keyboard.press('Escape'); assert.equal(await help.isVisible(), false); assert.equal(await root.locator('.sa-dialog').isVisible(), true);
            assert.ok(await info.evaluate(n => document.activeElement === n));
            await info.click(); await root.locator('[name="q"]').click(); assert.equal(await help.isVisible(), false);
            for (const name of ['question', 'q', 'query']) {
                assert.equal(await root.locator(`[name="${name}"]`).evaluate(n => !!n.parentElement.querySelector('button[type="submit"]')), true);
            }
            assert.equal(await root.locator('[name="category"]').evaluate(n => !!n.parentElement.querySelector('button[type="submit"]')), true);
            const first = root.locator('[data-cards] article').first();
            assert.ok(await first.locator('.sa-result-info').getAttribute('aria-label'));
            assert.ok(await first.locator('.sa-course-ongoing').isVisible());
            const size = await first.boundingBox(); if (zoom===1) assert.ok(size.height < 180, JSON.stringify(size));
            await root.locator('[data-back]').click(); await root.locator('nav [data-go="events"]').click();
            const events = root.locator('[data-events-results] article'); await events.nth(2).waitFor();
            assert.equal(await events.first().locator('h3 a').getAttribute('href'), 'https://example.org/concert/1');
            assert.equal((await events.first().innerText()).match(/2027/g).length, 1, 'Same-day end does not repeat the date');
            assert.equal((await events.nth(1).innerText()).match(/2027/g).length, 2, 'Overnight end retains its date');
            assert.match(await events.nth(1).innerText(), /Cancelled|Avlyst|Cancelado/);
            const layout = await root.locator('.sa-body').evaluate(n => ({width:n.clientWidth, scroll:n.scrollWidth})); assert.ok(layout.scroll <= layout.width+1, JSON.stringify({lang,width,zoom,layout}));
            const audit = await new AxeBuilder({page}).include('#salsanor-assistent').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
            audits.push({lang,width,zoom,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)}); assert.deepEqual(audit.violations.map(x=>({id:x.id,nodes:x.nodes.map(n=>n.target)})), []);
            await page.screenshot({path:`${out}/events-${lang}-${width}-${zoom}.png`}); checks.push({lang,width,zoom}); await context.close();
        }
        // Hold requests to observe every loading state, including cancellation and errors.
        const page = await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'}); page.on('pageerror',e=>errors.push(e.message));
        let response = {}, statusCode = 200, release, waiting; const requestedPages = [];
        await page.route(u=>endpoint(u.href).includes('/salsanor-assistent/v1/') && !endpoint(u.href).endsWith('/appearance'), async route=>{
            if (!waiting) return route.continue();
            requestedPages.push({route:endpoint(route.request().url()),page:new URL(route.request().url()).searchParams.get("page")});
            await waiting;
            try { await route.fulfill({status:statusCode,json:response}); } catch { /* Closed/cancelled request. */ }
        });
        const hold = (data, status=200) => {response=data;statusCode=status;waiting=new Promise(r=>release=r);};
        const finish = async () => {release(); waiting=undefined; await page.waitForFunction(()=>!document.querySelector('.sa-dialog .sa-loading'));};
        await page.goto(origin+'/?sa_lang=en'); const root=page.locator('#salsanor-assistent'); await root.locator('.sa-launcher').click();
        const assertBusy = async selector => {await root.locator(selector+'.sa-loading').waitFor();assert.equal(await root.locator(selector).getAttribute('role'),'status');assert.equal(await root.locator(selector).evaluate(n=>getComputedStyle(n.classList.contains('sa-loading-inline') ? n.closest('[data-view]').querySelector('.sa-button-loading') : n,n.classList.contains('sa-loading-inline') ? '::after' : '::before').animationName),'none');};
        hold(results.en);await root.locator('[name="question"]').fill('next beginner course');await root.locator('[data-ask] button').click();await assertBusy('[data-ask-status]');assert.ok(await root.locator('[data-ask] .sa-search-field .sa-button-loading').isVisible());assert.ok((await root.locator('[data-ask-status]').boundingBox()).height<=1);await page.screenshot({path:out+'/loading.png'});await finish();
        hold(results.en);await root.locator('[data-faq-search] button').click();await assertBusy('[data-faq-status]');assert.equal(await root.locator('[data-faq-results]').getAttribute('aria-busy'),'true');await finish();
        await root.locator('[data-back]').click();
        for (const [view,selector,data] of [['courses','[data-course-status]',courses.en['false']],['events','[data-events-status]',eventData],['membership','[data-member-status]',{items:{memberships:[]}}],['faq','[data-faq-status]',{items:[{id:1,title:'Partner?',url:'https://example.org/faq',excerpt:'Everyone is welcome'}],topics:[],more:false}],['rhythm','[data-beat-status]',{machines:[],stale:false}]]) {
            hold(data);await root.locator(`nav [data-go="${view}"]`).click();await assertBusy(selector);await finish();
            if(view==='faq') {hold({answer:{id:1,title:'Partner?',html:'<p>Come alone.</p>',url:'https://example.org/faq'}});await root.locator('[data-faq-id]').click();await assertBusy(selector);await finish();}
            await root.locator('[data-back]').click();
        }
        hold({},503);await root.locator('nav [data-go="events"]').click();await assertBusy('[data-events-status]');await finish();assert.match(await root.locator('[data-events-status]').innerText(),/could not be loaded/);await root.locator('[data-back]').click();
        hold(courses.en['false']);await root.locator('nav [data-go="courses"]').click();await assertBusy('[data-course-status]');await root.locator('[data-back]').click();await finish();assert.equal(await root.locator('[data-cards]').getAttribute('aria-busy'),null);
        const firstPage={...courses.en['false'],items:courses.en['false'].items.slice(0,3),total:6,page:1};
        hold(firstPage);await root.locator('nav [data-go="courses"]').click();await assertBusy('[data-course-status]');await finish();
        hold({...firstPage,page:2});await root.locator('[data-more]').click();await assertBusy('[data-course-status]');
        const visible=await root.locator('[data-more]').evaluate(n=>{const s=n.getBoundingClientRect(),b=n.closest('.sa-body').getBoundingClientRect();return s.top>=b.top-1&&s.bottom<=b.bottom+1});assert.ok(visible,'Loading more remains visible while scrolled');
        await page.emulateMedia({reducedMotion:'no-preference'});assert.equal(await root.locator('[data-more]').evaluate(n=>getComputedStyle(n,'::after').animationName),'sa-wait');
        await finish();assert.equal(await root.locator('[data-cards] article').count(),6);
        await root.locator('[data-back]').click();await page.emulateMedia({reducedMotion:'reduce'});
        const before=requestedPages.length;
        hold({...eventData,items:eventData.items.slice(0,1),more:true});await root.locator('nav [data-go="events"]').click();await assertBusy('[data-events-status]');await finish();
        hold({},503);await root.locator('[data-events-more]').click();await assertBusy('[data-events-status]');
        await root.locator('[data-events-more]').evaluate(n=>{n.click();n.click()});await finish();
        assert.equal(await root.locator('[data-events-more]').getAttribute('aria-disabled'),null);
        hold({...eventData,items:eventData.items.slice(1,2),more:false});await root.locator('[data-events-more]').click();await assertBusy('[data-events-status]');await finish();
        assert.deepEqual(requestedPages.slice(before).filter(x=>x.route.endsWith('/events')).map(x=>x.page),['1','2','2'],'Failed page is retried; duplicate clicks do not skip pages');
        assert.equal(await root.locator('[data-events-results] article').count(),2);
        // Older completions cannot remove a newer request's loader.
        await page.evaluate(async()=>{const {beginLoading}=await import('/wp-content/plugins/salsanor-assistent/assets/loading.js');const status=document.querySelector('[data-ask-status]');const a=new AbortController(),b=new AbortController();const old=beginLoading(status,'Loading',a.signal);const done=beginLoading(status,'New loading',b.signal);old();a.abort();if(!status.classList.contains('sa-loading'))throw Error('Old completion cleared current loader');done();if(status.classList.contains('sa-loading'))throw Error('Loader stuck');});
        assert.deepEqual(errors, []); await fs.writeFile(out+'/compact-ui.json',JSON.stringify({passed:true,checks,audits,pageErrors:errors,loading:['home search','unified search','courses','events','membership','FAQ list','FAQ detail','rhythm catalog','source failure','navigation abort','stale completion','scrolled pagination','animated and reduced-motion indicator','pagination retry and duplicate click guard']},null,2)+'\n');
        console.log(JSON.stringify({passed:true,layouts:checks.length,axeAudits:audits.length,loadingChecks:14,pageErrors:errors}));
    } finally { await browser.close(); }
})().catch(e=>{console.error(e);process.exitCode=1;});
