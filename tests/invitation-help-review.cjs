// Isolated admin help regression checks against the actual settings script and CSS.
const {chromium}=require('playwright'),fs=require('node:fs/promises'),path=require('node:path'),{execFileSync}=require('node:child_process');
const root=path.resolve(__dirname,'..'),base='http://127.0.0.1:9419',baseline=process.env.REVIEW_BASELINE;
if(baseline&&!/^[a-f0-9]{7,40}$/.test(baseline))throw Error('Invalid baseline SHA');
const html=`<!doctype html><html lang="en"><title>Settings help review</title><link rel="stylesheet" href="/assets/settings.css"><style>body{min-height:2200px;padding:180px 30px 0}.sa-settings{max-width:700px}</style><body><main class="sa-settings"><h1>Invitation settings</h1>
<form><div data-invitation-settings><section class="sa-settings-box"><div class="sa-field"><span class="sa-field-heading"><label for="delay">Delay</label><span data-settings-help class="sa-settings-help"><button type="button" class="sa-help-toggle" aria-label="Help: Delay" aria-expanded="false">i</button><span role="tooltip" class="sa-help-content" hidden>Wait while the page is visible and active. Forms and open menus block invitations. This explanation stays available while you read it.</span></span></span><input id="delay" type="number" value="10"></div></section><div data-invitation-list></div><div data-pilot-pages></div><button type="button" data-add-pilot>Add pilot</button><button type="button" data-add-invitation>Add invitation</button></div></form>
<section><form data-invitation-preview data-reasons="{}"><button type="submit">Preview</button><p data-invitation-status></p><div data-invitation-result></div></form></section></main><script src="/assets/invitation-settings.js"></script></body></html>`;
(async()=>{
 const browser=await chromium.launch({executablePath:'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',headless:true}),checks=[],errors=[];
 try{
  const page=await browser.newPage({viewport:{width:1000,height:800}});page.on('pageerror',e=>errors.push(e.message));
  await page.route(base+'/**',async route=>{
   const url=new URL(route.request().url());if(url.pathname==='/')return route.fulfill({contentType:'text/html',body:html});
   const file=url.pathname.slice(1);return route.fulfill({contentType:file.endsWith('.css')?'text/css':'text/javascript',body:baseline?execFileSync('git',['show',baseline+':'+file],{cwd:root}):await fs.readFile(path.join(root,file))});
  });
  await page.goto(base+'/',{waitUntil:'networkidle'});
  const button=page.locator('.sa-help-toggle'),tip=page.locator('[role="tooltip"]');
  await button.focus();await tip.waitFor({state:'visible'});const initial=await tip.boundingBox();await page.evaluate(()=>window.scrollBy(0,60));await page.waitForTimeout(100);
  checks.push({name:'Focused help remains open after scrolling and follows its trigger',passed:await tip.isVisible()&&await button.evaluate(n=>n===document.activeElement)&&Math.abs((await tip.boundingBox()).y-(initial.y-60))<2});
  await button.click();await tip.waitFor({state:'visible'});await tip.click();
  checks.push({name:'Clicking explanation text does not prematurely close pinned help',passed:await tip.isVisible()});
  await page.keyboard.press('Escape');checks.push({name:'Escape still dismisses help after reading the text',passed:!await tip.isVisible()});
  await button.focus();await button.click();await page.keyboard.press('Tab');checks.push({name:'Tabbing to a field closes help and retains normal form navigation',passed:!await tip.isVisible()&&await page.locator('#delay').evaluate(n=>n===document.activeElement)});
  await button.click();await page.locator('h1').click();checks.push({name:'Outside click closes pinned help',passed:!await tip.isVisible()});
  await button.click();await page.evaluate(()=>window.scrollTo(0,1400));await page.waitForTimeout(100);checks.push({name:'Help closes when its trigger leaves the viewport',passed:!await tip.isVisible()});
  checks.push({name:'No JavaScript errors',passed:errors.length===0});
  const report={passed:checks.every(c=>c.passed),revision:baseline||'working-tree',checks,pageErrors:errors};
  await fs.mkdir(path.join(root,'verification/invitations'),{recursive:true});await fs.writeFile(path.join(root,'verification/invitations/help-review'+(baseline?'-before':'')+'.json'),JSON.stringify(report,null,2)+'\n');console.log(JSON.stringify(report));if(!report.passed)process.exitCode=1;
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
