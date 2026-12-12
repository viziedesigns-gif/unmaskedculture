// Run with Playwright installed and a disposable, mail-disabled local Kinto
// database. Creates two users and a Circle. Set KINTO_TEST_URL to the local
// /challenge/ URL and optionally CHROME_PATH to a system Chromium executable.
const assert = require('node:assert/strict');
const {randomUUID} = require('node:crypto');
const {join} = require('node:path');
const {chromium} = require('playwright');

const root = new URL(process.env.KINTO_TEST_URL);
assert.equal(root.hostname, '127.0.0.1');
assert.equal(root.pathname, '/challenge/');
const url = path => new URL(path, root).href;
const errors = [];

async function open(browser, width, timezoneId) {
    const page = await browser.newPage({
        viewport: {width, height: width === 320 ? 640 : 844},
        timezoneId, reducedMotion: width === 320 ? 'reduce' : 'no-preference',
        isMobile: true, hasTouch: true
    });
    page.on('pageerror', error => errors.push(error.message));
    // PHP's single-worker test server cannot serve an open chat stream
    // alongside the second account.
    await page.route('**/*', route => {
        const target = new URL(route.request().url());
        return target.origin !== root.origin || target.pathname.endsWith('/sse_messages.php')
            ? route.abort() : route.continue();
    });
    return page;
}

async function setup(page, name) {
    const email = randomUUID() + '@example.test';
    const password = 'Kinto9-' + randomUUID();
    await page.fill('#first_name', name);
    await page.click('#next');
    await page.fill('#email', email);
    await page.click('#next');
    await page.fill('#password', 'x');
    assert.equal(await page.locator('.met').count(), 1);
    await page.fill('#password', password);
    assert.equal(await page.locator('.met').count(), 4);
    await page.click('#reveal');
    assert.equal(await page.getAttribute('#password', 'type'), 'text');
    await page.click('#reveal');
    await page.click('#next');
    await page.waitForURL('**/step1.php');
    await page.press('#year', 'End');
    await page.click('#next');
    assert.equal(await page.textContent('#stepNumber'), '4');
    await page.locator('#year').evaluate(input => {
        input.value = '2000';
        input.dispatchEvent(new Event('input'));
    });
    await page.click('[aria-label="Next month"]');
    await page.press('#day', 'End');
    assert.match(await page.textContent('#birthday'), /February 29, 2000/);
    await page.click('#next');
    assert.equal(await page.inputValue('#timezone'), await page.evaluate(() => Intl.DateTimeFormat().resolvedOptions().timeZone));
    if (name === 'Jamie') await page.selectOption('#timezone', 'America/Chicago');
    await page.click('#next');
    const photo = join(__dirname, '../assets/kinto-favicon/kinto-app-icon-192.png');
    await page.evaluate(() => {
        const stream = File.prototype.stream;
        File.prototype.stream = function () {
            File.prototype.stream = stream;
            throw new DOMException('Test photo', 'NotReadableError');
        };
    });
    await page.setInputFiles('#profile_pic', photo);
    await page.getByText(/could not be read/).waitFor();
    await page.setInputFiles('#profile_pic', photo);
    await page.waitForSelector('#previewPhoto:visible');
    await page.click('#next');
    await page.selectOption('#primary_goal', 'mood');
    await page.click('#next');
    return {email, password};
}

async function run(browser) {
    const owner = await open(browser, 390, 'Europe/Paris');
    await owner.goto(url('app/register.php'));
    await setup(owner, 'Jamie');
    await owner.check('[value=invite]');
    await owner.fill('[name=invite_code]', 'INVALID0');
    await owner.click('#next');
    await owner.getByText(/Check your invite code/).waitFor();
    assert.equal(await owner.locator('#profile_pic').evaluate(el => el.files.length), 1);
    await owner.check('[value=create]');
    await owner.fill('[name=circle_name]', 'Friday friends');
    await owner.click('#next');
    await owner.waitForURL('**/tour.php');
    const invite = new URL(await owner.inputValue('.invite input'));
    assert.equal(invite.origin, root.origin);
    await owner.goto(url('app/'));
    await owner.waitForURL('**/tour.php');
    await owner.click('#next');
    await owner.click('#back');
    const cards = await owner.locator('section h1').allTextContents();
    assert(cards.length > 0);
    for (const title of cards) {
        assert.equal(await owner.textContent('section:visible h1'), title);
        assert(await owner.isVisible('section:visible .why'));
        await owner.click('#next');
    }
    await owner.waitForURL('**/dashboard.php');
    assert.deepEqual(await owner.locator('.checklist-item .item-name').allTextContents(), cards);
    await owner.goto(url('app/settings/profile.php'));
    assert.equal(await owner.inputValue('#timezone'), 'America/Chicago');
    assert.equal(await owner.inputValue('#primary_goal'), 'mood');
    assert(await owner.locator('#profileEditorCover').evaluate(img => img.naturalWidth > 0));

    const guest = await open(browser, 320, 'Asia/Kolkata');
    await guest.goto(invite.href);
    await guest.click('a[href*="register.php"]');
    const account = await setup(guest, 'Avery');
    assert.equal(await guest.inputValue('[name=invite_code]'), invite.searchParams.get('code'));
    await guest.click('#next');
    await guest.waitForURL('**/tour.php');
    await guest.click('button[name=skip]');
    await guest.waitForURL('**/dashboard.php');
    await guest.click('.daily-invite');
    await guest.click('.circle-invitation button[type=submit]');
    await guest.waitForURL('**/feed.php?circle=*');
    const circle = new URL(guest.url()).searchParams.get('circle');
    const standing = async () => {
        const response = await guest.request.get(url('api/get_feed_context.php?circle=' + circle));
        const data = await response.json();
        return data.members.find(member => member.first_name === 'Jamie');
    };
    assert.equal((await standing()).current_streak, null);
    await owner.check('input[name=share_circle_progress]');
    await owner.click('#profileSaveButton');
    assert.equal((await standing()).current_streak, 0);
    const check = await owner.request.post(url('api/toggle_item.php'), {data: {item_id: 2, checked: true}});
    assert((await check.json()).success);
    assert.equal((await standing()).current_streak, 1);
    assert.equal((await standing()).done, 1);
    await guest.reload();
    const badge = guest.locator('.feed-member-chip').filter({hasText:'Jamie'}).locator('.standing-streak');
    assert.equal((await badge.textContent()).trim(), '1');
    assert(await guest.evaluate(() => document.body.scrollWidth <= innerWidth));
    await guest.goto(url('app/logout.php'));
    await guest.fill('#email', account.email);
    await guest.fill('#password', account.password);
    await guest.click('#login-form button[type=submit]');
    await guest.waitForURL('**/dashboard.php');
    assert.deepEqual(errors, []);
}

(async () => {
    const browser = await chromium.launch({executablePath: process.env.CHROME_PATH});
    try {
        await run(browser);
        console.log('PASS registration, profile, tour, referrals, privacy and cross-timezone streaks');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
