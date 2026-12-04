const assert = require('node:assert/strict');
const { chromium } = require('playwright-core');

const origin = process.env.SALSA_SITE || 'http://127.0.0.1:9401';
const rest = new URL('/?rest_route=/salsanor-assistent/v1/courses', origin);
const root = '#salsanor-assistent';
const links = {
    courses: 'https://www.salsanor.no/kurs/',
    membership: 'https://www.salsanor.no/om-oss/medlemskap-hos-salsanor/',
    contact: 'https://www.salsanor.no/om-oss/kontakt-oss/',
};
const emails = {
    norway: 'post@salsanor.no',
    oslo: 'oslo@salsanor.no',
    trondheim: 'kontakt@salsanortrondheim.no',
};

async function api(path, { params = {}, clock, q } = {}) {
    const url = new URL(rest);
    url.searchParams.set('rest_route', `/salsanor-assistent/v1/${path}`);
    url.searchParams.set('lang', 'nb');
    for (const [key, value] of Object.entries(params)) url.searchParams.set(key, value);
    const headers = {};
    if (clock) headers['X-SA-Test-Clock'] = clock;
    if (q) headers['Content-Type'] = 'application/json';
    return fetch(url, { headers, method: q ? 'POST' : 'GET', body: q ? JSON.stringify({ q }) : undefined });
}

async function verifyApi() {
    const original = await api('courses');
    assert.equal(original.status, 200);
    assert.match(original.headers.get('cache-control'), /no-store/);
    const data = await original.json();
    assert.equal(data.total, 7);
    assert.equal(data.expires_at, Date.parse('2026-12-02T00:00:00Z') / 1000);
    assert.deepEqual(data.items.map((item) => item.status), ['available', 'waiting', 'dropin', 'closed', 'unknown', 'external', 'available']);
    assert.equal(data.items[1].actions[0].label, 'Sett meg på venteliste');
    assert.equal(data.items[2].actions[0].label, 'Se tid og oppmøtested');
    assert.deepEqual(data.items[3].actions.map(({ kind }) => kind), ['details']);
    assert.deepEqual(data.items[4].actions.map(({ kind }) => kind), ['details']);
    assert.equal(data.items[3].next_session.starts_at, '2027-03-07T15:00:00+01:00');
    assert.equal(data.items[3].venue, 'Nytt teststed');
    assert.equal(data.items[3].room, 'Sal B');
    assert.equal(data.items[5].actions[0].url, 'https://example.org/register?a=1&b=2#start');
    assert.equal(data.items[5].actions[0].letsreg, false);
    assert.equal(data.items[0].actions[0].letsreg, true);
    for (const key of ['rnl_state', 'capacity', 'instructors', 'registration_scope']) {
        assert.ok(!JSON.stringify(data).includes(key));
    }

    const feb = (await (await api('courses', { q: 'Salsa Intro 13. februar' })).json()).items;
    const apr = (await (await api('courses', { q: 'Salsa Intro April 17', params: { lang: 'en' } })).json()).items;
    assert.equal(feb.length, 1);
    assert.equal(apr.length, 1);
    assert.notEqual(apr[0].id, feb[0].id);
    assert.ok(feb[0].actions[0].url.endsWith('/sintro1302'));
    assert.ok(apr[0].actions[0].url.endsWith('/sintro1704'));
    assert.equal((await fetch(feb[0].detail_url)).status, 200);
    assert.equal((await api('courses', { params: { weekday: 8 } })).status, 400);

    const expired = await (await api('courses', { clock: '2026-12-02T00:00:00Z', q: 'Salsa Intro 13. februar' })).json();
    assert.equal(expired.items[0].status, 'closed');
    assert.deepEqual(expired.items[0].actions.map(({ kind }) => kind), ['details']);
    console.log('A02–A03: exact group/date, source statuses, move, registration expiry, URL preservation and validation');

    const before = await (await api('navigation')).json();
    const after = await (await api('navigation', { clock: '2027-01-01T00:00:01+01:00' })).json();
    const expiredYear = await (await api('navigation', { clock: '2028-01-01T00:00:00+01:00' })).json();
    assert.ok(before.items.memberships.some((p) => p.year === 2026));
    assert.ok(before.items.memberships.some((p) => p.year === 2027 && p.label.includes('2027')));
    assert.ok(!after.items.memberships.some((p) => p.year === 2026));
    assert.ok(!expiredYear.items.memberships.some((p) => p.year === 2027));
    assert.equal(expiredYear.items.memberships[0].url, 'https://www.letsreg.com/no/register/SN_UNG#/');
    assert.match(expiredYear.items.memberships[0].rule, /23/);
    console.log('A04: December overlap, year boundaries and independent UNG registration');
}

async function verifyNoScript(browser) {
    const context = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 320, height: 640 } });
    const page = await context.newPage();
    await page.route('https://www.salsanor.no/**', (route) => route.fulfill({ body: 'Landing' }));
    for (const [view, url] of Object.entries(links)) {
        await page.goto(origin);
        const launcher = page.locator(`${root} .sa-launcher`);
        assert.ok(await launcher.locator('img').isVisible());
        await launcher.focus();
        await page.keyboard.press('Enter');
        for (const key of Object.keys(links)) assert.ok(await page.locator(`${root} nav [data-go="${key}"]`).isVisible());
        const destination = page.locator(`${root} nav [data-go="${view}"]`);
        assert.equal(await destination.getAttribute('href'), url);
        await Promise.all([page.waitForURL(url), destination.click()]);
    }
    await page.goto(origin);
    await page.locator('.sa-launcher').click();
    await page.locator('.sa-close').click();
    assert.ok(await page.locator('.sa-fallback').isHidden());
    await context.close();
    console.log('A01: all three native links navigated with JavaScript disabled at 320 CSS px');
}

async function verifyBrowser(browser) {
    const context = await browser.newContext({
        viewport: { width: 320, height: 640 }, permissions: ['clipboard-read', 'clipboard-write'],
    });
    const page = await context.newPage();
    const activity = [];
    const errors = [];
    page.on('request', (request) => {
        activity.push({ url: request.url(), type: request.resourceType(), method: request.method() });
    });
    page.on('pageerror', (error) => errors.push(error.message));
    await page.goto(origin);
    const panel = page.locator(root);
    const launcher = panel.locator('button.sa-launcher');
    const dialog = panel.locator('dialog');
    await launcher.waitFor();
    assert.equal(await launcher.getAttribute('aria-haspopup'), 'dialog');
    assert.ok(await launcher.locator('img').isVisible());
    assert.equal(activity.filter(({ url }) => /rest_route=.*salsanor-assistent/.test(url)).length, 0);
    assert.deepEqual(activity.filter(({ url }) => /^https?:/.test(url) && new URL(url).origin !== origin), []);

    await page.evaluate((root) => {
        window.saEvents = [];
        for (const name of ['panel_opened', 'answer_shown', 'rhythm_started', 'rhythm_stopped', 'panel_closed']) {
            document.querySelector(root).addEventListener(name, () => window.saEvents.push(name));
        }
    }, root);
    for (let count = 0; count < 3; count++) {
        await launcher.press(count === 0 ? 'Space' : 'Enter');
        assert.ok(await dialog.evaluate((node) => node.matches(':modal')));
        assert.equal(await launcher.getAttribute('aria-expanded'), 'true');
        assert.ok(await panel.locator('nav a').first().evaluate((node) => node === document.activeElement));
        for (const key of ['Shift+Tab', 'Shift+Tab', 'Tab']) await page.keyboard.press(key);
        assert.ok(await dialog.locator('[data-close]').evaluate((node) => node === document.activeElement));
        if (count === 0) await page.keyboard.press('Escape');
        if (count === 1) await dialog.locator('[data-close]').click();
        if (count === 2) await page.mouse.click(5, 5);
        assert.ok(await dialog.isHidden());
        assert.equal(await launcher.getAttribute('aria-expanded'), 'false');
        assert.ok(await launcher.evaluate((node) => document.activeElement === node));
        assert.ok(await launcher.locator('img').isVisible());
    }
    await launcher.locator('img').click();
    assert.ok(await dialog.locator('[data-figure] img').evaluate((image) => image.decode().then(() => image.naturalWidth > 0)));
    assert.ok(await dialog.locator('nav a').last().isVisible());
    const fits = () => dialog.evaluate((node) => {
        const box = node.getBoundingClientRect();
        const actions = [...node.querySelectorAll('nav a')].map((item) => item.getBoundingClientRect());
        return node.scrollWidth <= node.clientWidth && box.left >= -1 && box.right <= window.innerWidth + 1
            && actions.every((item) => item.top >= 0 && item.bottom <= window.innerHeight + 1);
    });
    assert.ok(await fits());
    await page.setViewportSize({ width: 640, height: 900 });
    await page.evaluate(() => { document.body.style.zoom = '2'; });
    assert.ok(await fits());
    await page.evaluate(() => { document.body.style.zoom = ''; });
    await page.setViewportSize({ width: 320, height: 640 });

    const find = panel.locator('[data-ask] textarea');
    await find.fill('Salsa Intro 13. februar');
    await panel.locator('[data-ask] button[type="submit"]').click();
    await panel.getByRole('heading', { name: 'Salsa Intro' }).waitFor();
    assert.equal(await panel.locator('[data-cards] article').count(), 1);
    assert.ok((await panel.getByRole('link', { name: 'Meld meg på · Salsa Intro' }).getAttribute('href')).endsWith('/sintro1302'));
    assert.ok(activity.some(({ url, method }) => url.includes('courses') && method === 'POST' && !url.includes('februar')));
    assert.ok(await panel.getByRole('heading', { name: 'Kurs i Oslo' }).evaluate((node) => node === document.activeElement));
    await panel.getByRole('button', { name: 'Tilbake' }).click();
    await panel.getByRole('link', { name: 'Bli medlem' }).click();
    await panel.getByRole('link', { name: /Ordinært medlemskap 2027/ }).waitFor();
    assert.equal(await panel.locator('[data-products] a').count(), 3);
    assert.match(await panel.locator('[data-products]').innerText(), /Se gjeldende pris i innmeldingen/);
    await panel.getByRole('button', { name: 'Tilbake' }).click();
    for (const [query, key] of [['Kontakt Oslo om kurs', 'oslo'], ['Trondheim', 'trondheim'], ['Kontakt', 'norway']]) {
        await find.fill(query);
        await panel.locator('[data-ask] button[type="submit"]').click();
        const recipient = panel.locator(`[data-recipient="${key}"] a`);
        assert.ok(await recipient.evaluate((node) => node === document.activeElement));
        for (const email of Object.values(emails)) {
            assert.ok(await panel.locator(`[href="mailto:${email}"]`).isVisible());
        }
        await panel.getByRole('button', { name: `Kopier ${emails[key]}` }).click();
        await panel.getByText('Adressen er kopiert.').waitFor();
        assert.equal(await page.evaluate(() => navigator.clipboard.readText()), emails[key]);
        await panel.getByRole('button', { name: 'Tilbake' }).click();
    }
    const events = await page.evaluate(() => window.saEvents);
    assert.equal(events.filter((event) => event === 'panel_opened').length, 4);
    assert.equal(events.filter((event) => event === 'panel_closed').length, 3);
    assert.ok(events.includes('answer_shown'));
    assert.ok(!events.includes('rhythm_started'));
    assert.ok(await panel.locator('[data-mascot-sound]').isHidden());
    const media = activity.filter(({ url, type }) => type === 'media' || /rive|\.riv\b|\.(wasm|mp3|ogg|wav|aac|m4a)\b|beat\.salsanor/i.test(url));
    assert.deepEqual(media, []);
    assert.deepEqual(errors, []);
    console.log('A01/A05: keyboard, focus return, repeat toggles, 320px, zoom, modal focus and dismissal, contacts and clipboard');
    console.log(`Network: ${activity.length} requests observed, zero Rive, Beat or audio requests`);

    await page.route('**/assets/figures/*.png', (route) => route.abort());
    await page.reload();
    await launcher.waitFor();
    assert.ok(await launcher.isVisible());
    await launcher.press('Enter');
    await panel.locator('[data-figure] img').waitFor({ state: 'hidden' });
    assert.ok(await panel.getByRole('link', { name: 'Kontakt oss' }).isVisible());
    // Close during a pending read, reopen immediately, then release the stale response.
    let release;
    let started;
    const held = new Promise((resolve) => { release = resolve; });
    const requested = new Promise((resolve) => { started = resolve; });
    await page.route((url) => (url.searchParams.get('rest_route') || url.pathname).endsWith('/courses'), async (route) => {
        started();
        await held;
        await route.fulfill({ json: { items: [], total: 0, filters: {} } });
    });
    await Promise.all([requested, dialog.locator('nav [data-go="courses"]').click()]);
    await page.keyboard.press('Escape');
    await launcher.click();
    await dialog.locator('nav [data-go="contact"]').click();
    release();
    await page.waitForLoadState('networkidle');
    assert.equal(await panel.getAttribute('data-active'), 'contact');
    assert.ok(await dialog.locator('[data-view="courses"]').isHidden());
    assert.deepEqual(errors, []);
    await context.close();

    const en = await browser.newPage({ extraHTTPHeaders: { 'X-SA-Test-Lang': 'en-gb' }, viewport: { width: 320, height: 640 }, reducedMotion: 'reduce' });
    await en.goto(origin);
    await en.getByRole('button', { name: 'Help', exact: true }).press('Enter');
    assert.ok(await en.getByRole('link', { name: 'Find a course and register' }).isVisible());
    assert.equal(await en.locator(`${root} nav [data-go="courses"]`).getAttribute('href'), 'https://www.salsanor.no/en/course/');
    const englishNavigation = en.waitForRequest((request) => {
        const url = new URL(request.url());
        return (url.searchParams.get('rest_route') || url.pathname).endsWith('/navigation') && url.searchParams.get('lang') === 'en-gb';
    });
    await Promise.all([englishNavigation, en.getByRole('link', { name: 'Become a member', exact: true }).click()]);
    await en.getByRole('link', { name: /Regular membership 2027/ }).waitFor();
    if (process.env.SALSA_TEST_SHORTCODE) {
        await en.goto(new URL(`/?page_id=${process.env.SALSA_TEST_SHORTCODE}`, origin).href);
        assert.equal(await en.locator(root).count(), 1);
    }
    await en.close();
    console.log('English rendering and missing image fallback passed');
}

(async () => {
    await verifyApi();
    const browser = await chromium.launch({ executablePath: process.env.CHROMIUM || '/usr/bin/chromium', args: ['--no-sandbox'] });
    try {
        await verifyNoScript(browser);
        await verifyBrowser(browser);
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
