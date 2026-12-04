const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const http = require('node:http'), path = require('node:path');
const plugin = path.resolve(__dirname, '..');
const out = process.env.SALSA_VERIFY_OUT || path.join(plugin, 'verification/0.8.6');
const fixture = `<!doctype html><html lang="nb"><meta charset="utf-8"><title>Orchestra release test</title>
<link rel="icon" href="data:,"><body><div id="egg" lang="nb"><button data-figure>Figure</button><button data-orchestra-open>Open orchestra</button></div>
<script type="module">import {connectOrchestra} from '/assets/orchestra/modal.js';window.orchestraModal=connectOrchestra(document.querySelector('#egg'));</script></body></html>`;
const mime = {'.js':'text/javascript','.css':'text/css','.wasm':'application/wasm','.json':'application/json'};
const server = http.createServer(async (request, response) => {
    try {
        const pathname = decodeURIComponent(new URL(request.url, 'http://localhost').pathname);
        if (pathname === '/') { response.setHeader('Content-Type', 'text/html'); response.end(fixture); return; }
        const file = path.resolve(plugin, '.' + pathname);
        if (!file.startsWith(path.join(plugin, 'assets') + path.sep)) throw Error('Path');
        response.setHeader('Content-Type', mime[path.extname(file)] || 'application/octet-stream');
        response.end(await fs.readFile(file));
    } catch { response.statusCode = 404; response.end('Not found'); }
});

(async () => {
    await fs.mkdir(out, { recursive: true });
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const base = 'http://127.0.0.1:' + server.address().port;
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
    const page = await browser.newPage(), checks = [], errors = [];
    page.on('pageerror', error => errors.push(error.message));
    try {
        await page.goto(base + '/');
        await page.waitForFunction(() => window.orchestraModal);
        await page.locator('#egg [data-orchestra-open]').click();
        await page.waitForFunction(() => orchestraModal.player);
        await page.evaluate(() => orchestraModal.player.ready);
        const button = page.locator('.sa-orchestra-dialog .sa-orchestra-fullscreen');
        // Model a browser that enters fullscreen before resolving requestFullscreen().
        await page.evaluate(() => {
            const shell = orchestraModal.dialog.querySelector('.sa-orchestra-shell');
            const nativeRequest = shell.requestFullscreen.bind(shell);
            shell.requestFullscreen = async options => {
                await nativeRequest(options);
                await new Promise(resolve => { window.finishFullscreenRequest = resolve; });
            };
        });
        for (const cancel of ['dialog', 'browser']) {
            await button.click();
            await page.waitForFunction(() => !!document.fullscreenElement && window.finishFullscreenRequest);
            if (cancel === 'dialog') await page.evaluate(() => orchestraModal.dialog.dispatchEvent(new Event('cancel', { cancelable: true })));
            else await page.keyboard.press('Escape');
            await page.waitForFunction(() => !document.fullscreenElement);
            await page.evaluate(() => { finishFullscreenRequest(); delete window.finishFullscreenRequest; });
            await page.waitForTimeout(100);
            assert.equal(await button.isDisabled(), false, cancel + ': fullscreen button unlocks after cancellation');
            assert.equal(await button.getAttribute('aria-pressed'), 'false', cancel + ': late request cannot restore expansion');
            assert.equal(await page.evaluate(() => orchestraModal.dialog.open), true);
            checks.push(cancel + ' Escape cancels a pending fullscreen request without locking controls or re-expanding');
        }
        await page.evaluate(async () => {
            orchestraModal.close();
            const panel = document.createElement('div'); panel.lang = 'es';
            panel.innerHTML = '<button data-figure>Figura</button><button data-orchestra-open>Orquesta</button>';
            document.body.append(panel);
            // Same module instance, as when two embeds share a page.
            const { connectOrchestra } = await import('/assets/orchestra/modal.js');
            window.secondOrchestra = connectOrchestra(panel);
            await secondOrchestra.open();
        });
        const names = await page.evaluate(() => [...document.querySelectorAll('.sa-orchestra-dialog')].map(dialog => ({
            labelledby: dialog.getAttribute('aria-labelledby'),
            ownTitle: dialog.querySelector('h2').textContent,
            resolvedTitle: document.getElementById(dialog.getAttribute('aria-labelledby'))?.textContent,
        })));
        assert.equal(new Set(names.map(item => item.labelledby)).size, names.length, 'Dialog labels have unique IDs');
        for (const name of names) assert.equal(name.resolvedTitle, name.ownTitle, 'Each dialog resolves its own translated name');
        checks.push('Multiple orchestra dialogs retain unique, correctly translated accessible names');
        assert.deepEqual(errors, []);
        await fs.writeFile(out + '/release-regressions.json', JSON.stringify({ passed: true, checks, pageErrors: errors }, null, 2) + '\n');
        console.log(checks.join('\n'));
    } finally { await browser.close(); await new Promise(resolve => server.close(resolve)); }
})().catch(error => { console.error(error); process.exitCode = 1; });
