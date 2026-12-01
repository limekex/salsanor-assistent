const assert = require('node:assert/strict');
const { chromium } = require('playwright-core');

const origin = process.env.SALSA_SITE || 'http://127.0.0.1:9401';
const settingsURL = new URL('/wp-admin/options-general.php?page=salsanor-assistent', origin).href;
const field = (name) => `[name="salsanor_assistent[${name}]"]`;
const root = '#salsanor-assistent';

async function signIn(page, username, password) {
    await page.goto(new URL('/wp-login.php', origin).href);
    await page.locator('#user_login').fill(username);
    await page.locator('#user_pass').fill(password);
    await Promise.all([page.waitForURL('**/wp-admin/**'), page.locator('#wp-submit').click()]);
}

async function save(page) {
    const before = await page.locator(field('_section')).inputValue();
    await Promise.all([
        page.waitForNavigation(),
        page.locator('.sa-settings input[type="submit"]').click(),
    ]);
    assert.equal(new URL(page.url()).searchParams.get('settings-updated'), 'true');
    assert.equal(await page.locator(field('_section')).inputValue(), before);
}

async function corners(admin, guest) {
    for (const [corner, figure, x, y] of [
        ['bottom-right', 'Guiro', 16, 64], ['bottom-left', 'Conga', 0, 0],
        ['top-right', 'Sving', 8, 12], ['top-left', 'Campana', 25, 38],
    ]) {
        await admin.locator(field('corner')).selectOption(corner);
        await admin.locator(field('offset_x')).fill(String(x));
        await admin.locator(field('offset_y')).fill(String(y));
        await admin.locator(field('figure') + `[value="${figure}"]`).check();
        await save(admin);
        for (const width of [320, 1280]) {
            const height = width === 320 ? 568 : 800;
            await guest.setViewportSize({ width, height });
            await guest.goto(origin);
            const launcher = guest.getByRole('button', { name: 'Hjelp', exact: true });
            const box = await launcher.boundingBox();
            assert.equal(await guest.locator(root).getAttribute('data-corner'), corner);
            assert.equal(await launcher.locator('[data-figure]').getAttribute('data-figure'), figure);
            const left = corner.endsWith('left') ? x : width - x - box.width;
            const top = corner.startsWith('top') ? y : height - y - box.height;
            assert.ok(Math.abs(box.x - left) < 1 && Math.abs(box.y - top) < 1, corner);
            if (y === 64) {
                await guest.evaluate(() => {
                    const banner = document.createElement('aside');
                    banner.id = 'sa-test-banner';
                    banner.style.cssText = 'position:fixed;bottom:0;left:0;width:100%;height:54px;background:white';
                    document.body.append(banner);
                });
                assert.ok(box.y + box.height <= (await guest.locator('#sa-test-banner').boundingBox()).y);
            }
            await launcher.locator('img').click();
            assert.equal(await guest.locator('dialog:modal nav a').count(), 3);
            await guest.keyboard.press('Escape');
            assert.ok(await launcher.locator('img').isVisible());
        }
    }
    await admin.locator(field('offset_x')).fill('400');
    await admin.locator(field('offset_y')).fill('400');
    await save(admin);
    await guest.setViewportSize({ width: 320, height: 240 });
    await guest.goto(origin);
    const box = await guest.locator('.sa-launcher').boundingBox();
    assert.ok(box.x >= 0 && box.y >= 0 && box.x + box.width <= 320 && box.y + box.height <= 240);
    console.log('All four saved corners, four figures, exact offsets, banner clearance and small viewport bounds passed.');
}

async function run() {
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM || '/usr/bin/chromium', args: ['--no-sandbox'] });
    const admin = await browser.newPage({ javaScriptEnabled: false });
    const member = await browser.newPage({ javaScriptEnabled: false });
    const guest = await browser.newPage();
    try {
        await signIn(admin, process.env.SALSA_ADMIN_USER, process.env.SALSA_ADMIN_PASSWORD);
        await signIn(member, process.env.SALSA_MEMBER_USER, process.env.SALSA_MEMBER_PASSWORD);
        assert.equal((await member.goto(settingsURL)).status(), 403);
        await admin.goto(settingsURL);
        const start = await admin.locator('.sa-settings form').evaluate((form) => Object.fromEntries(new FormData(form)));
        assert.equal(start['salsanor_assistent[audience]'], 'everyone');
        assert.equal(start['salsanor_assistent[enabled]'], '1');
        try {
            await admin.setViewportSize({ width: 320, height: 640 });
            assert.equal(await admin.locator('.sa-settings .nav-tab').count(), 4);
            assert.ok(await admin.locator('.sa-picks').evaluate((picks) => picks.getBoundingClientRect().right <= innerWidth));
            await corners(admin, guest);

            for (const [audience, enabled, expected] of [
                ['logged_in', true, [false, true, true]],
                ['admins', true, [false, false, true]], ['admins', false, [false, false, false]],
            ]) {
                await admin.locator(field('audience')).selectOption(audience);
                await admin.locator(field('enabled')).setChecked(enabled);
                await save(admin);
                for (const [index, page] of [guest, member, admin].entries()) {
                    const routes = ['/', ...(process.env.SALSA_TEST_SHORTCODE ? ['/?page_id=' + process.env.SALSA_TEST_SHORTCODE] : [])];
                    for (const route of routes) {
                        const response = await page.goto(new URL(route, origin).href);
                        assert.equal(await page.locator(root).count(), Number(expected[index]));
                        assert.equal(await page.locator('#salsanor-assistent-css').count(), Number(expected[index]));
                        assert.equal(await page.locator('#salsanor-assistent-js-module').count(), Number(expected[index]));
                        if (expected[index]) {
                            assert.match(response.headers()['cache-control'], /private.*no-store/);
                            assert.equal(response.headers()['cdn-cache-control'], 'no-store');
                            assert.ok((await page.locator('.sa-launcher').boundingBox()).y >= (await page.locator('#wpadminbar').boundingBox()).height);
                        }
                    }
                }
                await admin.goto(settingsURL);
            }
            for (const tab of ['contacts', 'pages', 'memberships']) {
                await admin.locator(`.sa-settings .nav-tab[href$="tab=${tab}"]`).click();
                const values = () => admin.locator('.sa-settings form').evaluate((form) =>
                    [...new FormData(form)].filter(([key]) => key.startsWith('salsanor_assistent[')));
                const before = await values();
                await save(admin);
                assert.deepEqual(await values(), before);
            }
            await admin.goto(settingsURL);
            assert.equal(await admin.locator(field('enabled')).isChecked(), false);
            assert.equal(await admin.locator(field('audience')).inputValue(), 'admins');
            assert.equal(await admin.locator(field('corner')).inputValue(), 'top-left');
        } finally {
            await admin.goto(settingsURL);
            for (const key of ['audience', 'corner']) await admin.locator(field(key)).selectOption(start[`salsanor_assistent[${key}]`]);
            for (const key of ['offset_x', 'offset_y']) await admin.locator(field(key)).fill(start[`salsanor_assistent[${key}]`]);
            await admin.locator(field('figure') + `[value="${start['salsanor_assistent[figure]']}"]`).check();
            await admin.locator(field('enabled')).check();
            await save(admin);
        }
        console.log('Native tab forms, settings retention, roles, master switch, private cache policy and asset visibility passed.');
    } finally {
        await browser.close();
    }
}
run().catch((error) => { console.error(error); process.exitCode = 1; });
