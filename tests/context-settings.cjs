const {chromium}=require('playwright'), AxeBuilder=require('@axe-core/playwright').default;
const assert=require('node:assert/strict'),fs=require('node:fs/promises');
(async()=>{
    const base='http://127.0.0.1:9418',out='verification/context',account=JSON.parse(await fs.readFile('/tmp/sa-phase-b-account.json','utf8'));
    const browser=await chromium.launch({executablePath:process.env.CHROMIUM||'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true});
    const audits=[],checks=[],errors=[];
    try {
        await fs.mkdir(out,{recursive:true});const context=await browser.newContext({viewport:{width:1280,height:900}}),page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(e.message));
        await page.goto(base+'/wp-login.php');await page.locator('#user_login').fill(account.user);await page.locator('#user_pass').fill(account.password);await page.locator('#wp-submit').click();await page.waitForURL('**/wp-admin/**');
        await page.goto(base+'/wp-admin/options-general.php?page=salsanor-assistent&tab=context');
        const rows=page.locator('[data-context-rule]'),add=page.locator('[data-add-context]'),preview=page.locator('[data-context-preview]'),status=preview.locator('[data-context-status]'),form=page.locator('form[action$="options.php"]');
        const previous=await rows.evaluateAll(rows=>rows.map(row=>Object.fromEntries([...row.querySelectorAll('[data-rule-key]')].map(input=>[input.dataset.ruleKey,input.value]))));
        const restore=async()=>{
            while(await rows.count())await rows.first().locator('[data-remove-context]').click();
            for(const record of previous){await add.click();const row=rows.last();await row.locator('[data-rule-key="type"]').selectOption(record.type);for(const [key,value]of Object.entries(record))if(key!=='type')await row.locator(`[data-rule-key="${key}"]`).evaluate((input,value)=>input.value=value,value);}
            await Promise.all([page.waitForNavigation(),form.locator('#submit').click()]);
        };
        const save=()=>Promise.all([page.waitForNavigation(),form.locator('#submit').click()]);
        try{
            while(await rows.count())await rows.first().locator('[data-remove-context]').click();
            await add.focus();await page.keyboard.press('Enter');assert.equal(await rows.first().locator('[data-rule-key="page_id"]').evaluate(n=>document.activeElement===n),true);
            const row=rows.first();await row.locator('[data-rule-key="page_id"]').fill(String(account.faq));
            await row.locator('[data-rule-key="type"]').selectOption('course');assert.equal(await row.locator('[data-rule-key="group_id"]').isVisible(),true);assert.equal(await row.locator('[data-rule-key="occurrence_id"]').isVisible(),false);
            await row.locator('[data-rule-key="period_id"]').fill('999999');await row.locator('[data-rule-key="group_id"]').fill('999999');
            const faqResponse=await page.request.get(base+'/?rest_route=/salsanor-assistent/v1/faqs&id='+account.faq+'&lang=nb');const faq=(await faqResponse.json()).answer;assert.ok(faq?.url);
            await preview.locator('[name="url"]').fill(faq.url);await preview.locator('[name="lang"]').selectOption('nb');await preview.locator('button').click();await status.getByText(/Kun generell hjelp|General help only/).waitFor();checks.push('Unsaved invalid course mapping gives generic preview');
            await row.locator('[data-rule-key="type"]').selectOption('faq');assert.equal(await row.locator('[data-rule-key="group_id"]').isVisible(),false);
            await preview.locator('button').click();await preview.locator('[data-context-result] a').waitFor();assert.equal(await preview.locator('[data-context-result] a').getAttribute('href'),faq.url);checks.push('Unsaved public FAQ preview through authenticated REST nonce');
            await save();assert.equal(await rows.first().locator('[data-rule-key="type"]').inputValue(),'faq');checks.push('Settings API saves mapping');
            await rows.first().locator('[data-rule-key="type"]').selectOption('exclude');await preview.locator('[name="url"]').fill(faq.url);await preview.locator('button').click();await status.getByText(/Kun generell hjelp|General help only/).waitFor();
            await page.reload();assert.equal(await rows.first().locator('[data-rule-key="type"]').inputValue(),'faq');checks.push('Preview does not save unsaved exclusion');
            await add.click();await rows.last().locator('[data-rule-key="page_id"]').fill(String(account.faq));await save();assert.equal(await rows.count(),1);assert.equal(await page.locator('.settings-error').count()>0,true);checks.push('Duplicate mappings rejected without losing previous settings');
            await rows.first().locator('[data-rule-key="type"]').selectOption('course');
            for(const width of [320,1280]){
                await page.setViewportSize({width,height:900});const audit=await new AxeBuilder({page}).include('.sa-settings').withTags(['wcag2a','wcag2aa','wcag21aa','wcag22aa']).analyze();
                audits.push({width,violations:audit.violations,incomplete:audit.incomplete.map(x=>x.id)});assert.deepEqual(audit.violations.map(x=>({id:x.id,nodes:x.nodes.map(n=>n.target)})),[]);
                assert.equal(await page.locator('.sa-settings').evaluate(n=>n.scrollWidth<=n.clientWidth+1),true);await page.screenshot({path:out+'/settings-'+width+'.png',fullPage:true});
            }
            await rows.first().locator('[data-remove-context]').focus();await page.keyboard.press('Enter');assert.equal(await add.evaluate(n=>document.activeElement===n),true);await save();assert.equal(await rows.count(),0);checks.push('Keyboard add/remove focus and clearing all mappings');
        } finally {await restore();}
        assert.deepEqual(errors,[]);await fs.writeFile(out+'/settings.json',JSON.stringify({passed:true,checks,audits,pageErrors:errors},null,2)+'\n');console.log(JSON.stringify({passed:true,checks,axeAudits:audits.length}));
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
