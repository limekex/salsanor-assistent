const {chromium}=require('playwright'), AxeBuilder=require('@axe-core/playwright').default;
const assert=require('node:assert/strict'),fs=require('node:fs/promises');
(async()=>{
    const base='http://127.0.0.1:9418',out='verification/context',account=JSON.parse(await fs.readFile('/tmp/sa-phase-b-account.json','utf8'));
    const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
    const audits=[],checks=[],errors=[];
    try {
        await fs.mkdir(out,{recursive:true});const context=await browser.newContext({viewport:{width:1280,height:900}}),page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
        await page.route(url=>!url.href.startsWith(base+'/'),route=>route.abort());
        await page.goto(base+'/wp-login.php',{waitUntil:'domcontentloaded'});
        // WordPress moves focus after 200 ms; do not race that script while filling credentials.
        await page.waitForFunction(()=>document.activeElement?.id==='user_login');
        await page.locator('#user_login').fill(account.user);await page.locator('#user_pass').fill(account.password);await page.locator('#wp-submit').click();await page.waitForURL('**/wp-admin/**',{waitUntil:'domcontentloaded'});
        await page.goto(base+'/wp-admin/options-general.php?page=salsanor-assistent&tab=context',{waitUntil:'domcontentloaded',timeout:30000});
        const rows=page.locator('[data-context-rule]'),add=page.locator('[data-add-context]'),preview=page.locator('[data-context-preview]'),status=preview.locator('[data-context-status]'),form=page.locator('form[action$="options.php"]');
        const previous=await rows.evaluateAll(rows=>rows.map(row=>Object.fromEntries([...row.querySelectorAll('[data-rule-key]')].map(input=>[input.dataset.ruleKey,input.value]))));
        const restore=async()=>{
            while(await rows.count())await rows.first().locator('[data-remove-context]').click();
            for(const record of previous){await add.click();const row=rows.last();await row.locator('[data-rule-key="type"]').selectOption(record.type);for(const [key,value]of Object.entries(record))if(key!=='type')await row.locator(`[data-rule-key="${key}"]`).evaluate((input,value)=>input.value=value,value);}
            await Promise.all([page.waitForNavigation({waitUntil:'domcontentloaded'}),form.locator('#submit').click()]);
        };
        const save=()=>Promise.all([page.waitForNavigation({waitUntil:'domcontentloaded'}),form.locator('#submit').click()]);
        const search=(row,key)=>row.locator('[data-context-search="'+key+'"]');
        const choose=async(row,key,query,id,keyboard=false)=>{
            const input=search(row,key);await input.fill(query);
            const list=row.locator('[data-context-field="'+key+'"] [role="listbox"]');
            await list.getByRole('option').filter({hasText:'#'+id+' ·'}).waitFor();
            if(keyboard){await input.press('ArrowDown');await input.press('Enter');}
            else await list.getByRole('option').filter({hasText:'#'+id+' ·'}).click();
            assert.equal(await row.locator('[data-rule-key="'+key+'"]').inputValue(),String(id));
        };
        let lookupError=false, oldLookup, holdHydration=false, hydration, failMore=true;const lookupPages=[];
        await page.route(url=>url.searchParams.get('rest_route')==='/salsanor-assistent/v1/context/lookup',async route=>{
            const body=route.request().postDataJSON();
            if(body.query==='Paged choices'){
                lookupPages.push(body.page);if(body.page===2&&failMore)return route.fulfill({status:503,json:{error:'retry'}});
                const items=Array.from({length:23},(_,i)=>({id:9000+i,title:'Identical title',description:'Occurrence '+i}));
                return route.fulfill({json:{items:items.slice((body.page-1)*20,body.page*20),more:body.page===1,page:body.page}});
            }
            if(holdHydration && body.field==='page_id' && body.id===account.faq){hydration=route;return;}
            if(body.query==='old race'){oldLookup=route;return;}
            if(body.query==='new race')return route.fulfill({json:{items:[{id:888,title:'Current result',description:'Page'}],more:false}});
            if(!['period_id','group_id'].includes(body.field))return route.continue();
            if(lookupError)return route.fulfill({status:503,json:{error:'unavailable'}});
            const periods=[{id:11,title:'Spring A',description:'2027-01-01'},{id:22,title:'Spring B',description:'2027-02-01'}];
            let items=body.field==='period_id'?periods:[{id:101,title:'Salsa',description:'#11 · Spring A',period:periods[0]},{id:202,title:'Salsa',description:'#22 · Spring B',period:periods[1]}];
            items=items.filter(x=>(!body.id||x.id===body.id)&&(!body.period_id||x.period?.id===body.period_id)&&(!body.query||(String(x.id)+' '+x.title).toLowerCase().includes(body.query.toLowerCase())));
            return route.fulfill({json:{items,more:false}});
        });
        try{
            while(await rows.count())await rows.first().locator('[data-remove-context]').click();
            await add.focus();await page.keyboard.press('Enter');const row=rows.first();
            assert.equal(await search(row,'page_id').evaluate(n=>document.activeElement===n),true);
            const faqResponse=await page.request.get(base+'/?rest_route=/salsanor-assistent/v1/faqs&id='+account.faq+'&lang=nb');const faq=(await faqResponse.json()).answer;assert.ok(faq?.url);
            await choose(row,'page_id',String(account.faq),account.faq,true);assert.match(await search(row,'page_id').inputValue(),/partner/);
            for(const type of ['home','courses','course','event','faq','article','membership','exclude']){
                await row.locator('[data-rule-key="type"]').selectOption(type);await choose(row,'page_id','partner',account.faq);
                const expected={home:['page_id'],courses:['page_id'],course:['page_id','period_id','group_id','faq_id','rhythm'],event:['page_id','occurrence_id','faq_id','rhythm'],faq:['page_id','faq_id','rhythm'],article:['page_id','faq_id','rhythm'],membership:['page_id'],exclude:['page_id']}[type];
                assert.deepEqual(await row.locator('[data-context-field]:visible').evaluateAll(fields=>fields.map(f=>f.dataset.contextField)),expected,'Relevant fields for '+type);
                for(const field of await row.locator('[data-context-field]').all())assert.equal(await field.locator('[data-rule-key]').isDisabled(),!(await field.isVisible()));
            }checks.push('Page/content lookup by ID and title for every page type, with keyboard selection');
            checks.push('Every page type shows and enables only its supported fields');
            await page.evaluate(()=>{window.originalLookupFetch=window.fetch;window.fetch=(url,options)=>originalLookupFetch(url,{...options,signal:undefined});});
            const height=(await row.locator('[data-context-field="page_id"]').boundingBox()).height;
            await search(row,'page_id').fill('old race');await row.locator('[data-context-field="page_id"].sa-lookup-busy').waitFor();
            assert.ok(Math.abs((await row.locator('[data-context-field="page_id"]').boundingBox()).height-height)<1,'Loading uses the field without adding a row');
            assert.equal(await row.locator('[data-rule-key="page_id"]').inputValue(),'');assert.equal(await search(row,'page_id').evaluate(n=>n.validity.valid),false);
            await search(row,'page_id').fill('new race');await row.locator('[role="option"]').filter({hasText:'Current result'}).waitFor();
            assert.ok(oldLookup);await oldLookup.fulfill({json:{items:[{id:777,title:'Old result',description:'Page'}],more:false}});await page.waitForTimeout(100);
            assert.equal(await row.locator('[role="option"]').filter({hasText:'Old result'}).count(),0);await page.locator('h1').click();assert.equal(await search(row,'page_id').getAttribute('aria-expanded'),'false');
            await page.evaluate(()=>window.fetch=window.originalLookupFetch);await choose(row,'page_id',String(account.faq),account.faq);checks.push('Inline loading, unresolved-text validation, stale response rejection and outside close');
            await search(row,'page_id').fill('Paged choices');const more=row.locator('.sa-context-more').first();await more.waitFor();
            assert.equal(await row.locator('[role="option"]').count(),20);
            for(const width of [320,1280]){
                await page.setViewportSize({width,height:900});const audit=await new AxeBuilder({page}).include('.sa-settings').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
                audits.push({width,paginated:true,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});assert.deepEqual(audit.violations.map(x=>x.id),[]);
                await page.screenshot({path:out+'/lookup-more-'+width+'.png',fullPage:true});
            }
            await search(row,'page_id').press('Tab');assert.equal(await more.evaluate(n=>document.activeElement===n),true);
            await more.press('Enter');await row.locator('[data-context-field="page_id"] .sa-context-results p').getByText(/Could not load|Kunne ikke/).waitFor();assert.equal(await row.locator('[role="option"]').count(),20);
            failMore=false;await more.evaluate(n=>{n.click();n.click();});await page.waitForFunction(()=>document.querySelectorAll('[data-context-field="page_id"] [role="option"]').length===23);
            assert.deepEqual(lookupPages,[1,2,2]);assert.equal(await search(row,'page_id').evaluate(n=>document.activeElement===n),true);
            await search(row,'page_id').press('Enter');assert.equal(await row.locator('[data-rule-key="page_id"]').inputValue(),'9020');
            await choose(row,'page_id',String(account.faq),account.faq);checks.push('Keyboard pagination reaches later identical titles; failed page is retried and double clicks are ignored');
            await row.locator('[data-rule-key="type"]').selectOption('course');assert.equal(await search(row,'group_id').isVisible(),true);assert.equal(await search(row,'occurrence_id').isVisible(),false);
            await choose(row,'group_id','202',202,true);assert.equal(await row.locator('[data-rule-key="period_id"]').inputValue(),'22');assert.match(await search(row,'period_id').inputValue(),/Spring B/);
            await choose(row,'period_id','11',11);assert.equal(await row.locator('[data-rule-key="group_id"]').inputValue(),'');
            await search(row,'group_id').fill('Salsa');await row.locator('[data-context-field="group_id"] [role="option"]').waitFor();
            assert.equal(await row.locator('[data-context-field="group_id"] [role="option"]').count(),1);await search(row,'group_id').press('ArrowDown');await search(row,'group_id').press('Enter');
            assert.equal(await row.locator('[data-rule-key="group_id"]').inputValue(),'101');checks.push('Group selection fills period; changing period clears group and filters choices');
            lookupError=true;await search(row,'group_id').fill('test');await row.locator('[data-context-field="group_id"] .sa-context-results p').getByText(/Could not load|Kunne ikke/).waitFor();
            assert.equal(await row.locator('[data-rule-key="group_id"]').inputValue(),'');await search(row,'group_id').press('Escape');assert.equal(await search(row,'group_id').getAttribute('aria-expanded'),'false');
            lookupError=false;await choose(row,'group_id','101',101);checks.push('Lookup failure preserves no stale ID; Escape and retry work');
            await preview.locator('[name="url"]').fill(faq.url);await preview.locator('[name="lang"]').selectOption('nb');await preview.locator('button').click();await status.getByText(/Kun generell hjelp|General help only/).waitFor();checks.push('Missing real RegiNor yields general preview even for a selected fixture course');
            await row.locator('[data-rule-key="type"]').selectOption('event');await search(row,'occurrence_id').fill('Heldagsfestival');await row.locator('[data-context-field="occurrence_id"] [role="option"]').waitFor();
            assert.match(await row.locator('[data-context-field="occurrence_id"] [role="option"]').first().innerText(),/20[0-9]{2}-[0-9]{2}-[0-9]{2}/);
            await search(row,'occurrence_id').press('ArrowDown');await search(row,'occurrence_id').press('Enter');assert.ok(Number(await row.locator('[data-rule-key="occurrence_id"]').inputValue())>0);checks.push('Actual TEC choice includes occurrence ID and date');
            await row.locator('[data-rule-key="type"]').selectOption('faq');await preview.locator('button').click();await preview.locator('[data-context-result] a').waitFor();assert.equal(await preview.locator('[data-context-result] a').getAttribute('href'),faq.url);
            await choose(row,'faq_id',String(account.faq),account.faq,true);assert.equal(await row.locator('[data-rule-key="rhythm"]').isVisible(),true);
            await save();assert.equal(await rows.first().locator('[data-rule-key="type"]').inputValue(),'faq');await page.waitForFunction(()=>document.querySelector('[data-context-search="page_id"]').value.includes('partner'));checks.push('Saving stores numeric ID and restores its name on reload');assert.equal(await rows.first().locator('[data-rule-key="faq_id"]').inputValue(),String(account.faq));checks.push('Optional editorial FAQ lookup is searchable and persists alongside the rhythm selector');
            holdHydration=true;await page.reload({waitUntil:'domcontentloaded'});await rows.first().locator('[data-context-field="page_id"].sa-lookup-busy').waitFor();await page.locator('h1').click();
            assert.ok(hydration);holdHydration=false;await hydration.fulfill({json:{items:[{id:account.faq,title:'Må jeg ha partner på kurs?',description:'FAQ · NB'}],more:false}}).catch(()=>{});
            await page.waitForFunction(()=>document.querySelector('[data-context-search="page_id"]').value.includes('partner'),null,{timeout:2000});checks.push('Clicking elsewhere does not cancel saved-label hydration');
            await rows.first().locator('[data-rule-key="type"]').selectOption('exclude');await preview.locator('[name="url"]').fill(faq.url);await preview.locator('button').click();await status.getByText(/Kun generell hjelp|General help only/).waitFor();
            await page.reload({waitUntil:'domcontentloaded'});assert.equal(await rows.first().locator('[data-rule-key="type"]').inputValue(),'faq');checks.push('Preview does not save unsaved exclusion');
            await add.click();await choose(rows.last(),'page_id',String(account.faq),account.faq);await save();assert.equal(await rows.count(),1);assert.equal(await page.locator('.settings-error').count()>0,true);checks.push('Duplicate mappings rejected without losing previous settings');
            for(const width of [320,1280]){
                await page.setViewportSize({width,height:900});await search(rows.first(),'page_id').fill('partner');await rows.first().locator('[role="option"]').first().waitFor();await search(rows.first(),'page_id').press('ArrowDown');
                const audit=await new AxeBuilder({page}).include('.sa-settings').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
                audits.push({width,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});assert.deepEqual(audit.violations.map(x=>({id:x.id,nodes:x.nodes.map(n=>n.target)})),[]);
                assert.equal(await page.locator('.sa-settings').evaluate(n=>n.scrollWidth<=n.clientWidth+1),true);await page.screenshot({path:out+'/lookup-'+width+'.png',fullPage:true});
                await search(rows.first(),'page_id').press('Escape');
            }
            let pendingPreview;
            const previewUrl=url=>url.searchParams.get('rest_route')==='/salsanor-assistent/v1/context/preview';
            await page.route(previewUrl,route=>{pendingPreview=route;});await page.clock.install();
            await preview.locator('button').click();for(let i=0;i<30&&!pendingPreview;i++)await page.waitForTimeout(50);assert.ok(pendingPreview);
            await page.clock.runFor(10001);assert.equal(await status.textContent(),await preview.getAttribute('data-error'));
            await pendingPreview.fulfill({json:{type:'article',page:{title:'Stale preview',url:base}}}).catch(()=>{});
            assert.equal(await preview.locator('[data-context-result]').innerText(),'');await page.unroute(previewUrl);await page.clock.resume();checks.push('Preview timeout reports an error and ignores a late response');
            await rows.first().locator('[data-remove-context]').focus();await page.keyboard.press('Enter');assert.equal(await add.evaluate(n=>document.activeElement===n),true);await save();assert.equal(await rows.count(),0);checks.push('Keyboard add/remove focus and clearing all mappings');
        } finally {await restore();}
        assert.deepEqual(errors,[]);await fs.writeFile(out+'/settings.json',JSON.stringify({passed:true,checks,audits,pageErrors:errors},null,2)+'\n');console.log(JSON.stringify({passed:true,checks,axeAudits:audits.length}));
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
