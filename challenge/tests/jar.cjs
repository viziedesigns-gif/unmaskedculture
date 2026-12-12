// Requires Playwright and the disposable local setup used by onboarding.cjs.
// Sign in as a fresh, onboarded test account with an empty Jar.
const assert = require('node:assert/strict');
const {chromium} = require('playwright');

const root = new URL(process.env.KINTO_TEST_URL);
assert.equal(root.hostname, '127.0.0.1');
assert.equal(root.pathname, '/challenge/');
const email = process.env.KINTO_TEST_EMAIL;
assert.match(email, /@example\.test$/);
const url = path => new URL(path, root).href;

async function exercise(browser) {
    const page = await browser.newPage({viewport:{width:390,height:844}, isMobile:true, hasTouch:true});
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/*', route => new URL(route.request().url()).origin === root.origin ? route.continue() : route.abort());
    await page.goto(url('app/'));
    await page.fill('#email', email);
    await page.fill('#password', process.env.KINTO_TEST_PASSWORD);
    await page.click('#login-form button[type=submit]');
    await page.waitForURL('**/dashboard.php');
    await page.goto(url('app/jar.php'));
    const letters = page.locator('#jarLetters use');
    assert.equal(await letters.count(), 0);
    assert(await page.isHidden('#jarPullButton'));
    await page.click('#jarObject');
    await page.fill('#jarMessage','My first note.');
    await page.keyboard.press('Escape');
    await page.getByText('Resume draft').click();
    assert.equal(await page.inputValue('#jarMessage'),'My first note.');
    const submit = () => page.click('#jarAddForm button[type=submit]');
    await page.route('**/jar_add.php', route => route.abort(), {times:1});
    await submit();
    await page.getByText(/draft is still here/).waitFor();
    assert.equal(await page.inputValue('#jarMessage'),'My first note.');
    await submit();
    await page.waitForSelector('#jarPullButton:enabled');
    assert.equal(await letters.count(), 1);
    assert.equal(await page.textContent('#jarEntryCount'),'1 note saved');

    const original = await page.textContent('#jarPromptText');
    await page.click('#jarNextPrompt');
    await page.click('#jarPrompt');
    assert.notEqual(await page.textContent('#jarQuestion'), original);
    assert.equal(await page.textContent('#jarQuestion'), await page.textContent('#jarPromptText'));
    await page.fill('#jarMessage', 'Second note <b>in plain text</b>');
    await submit();
    await page.waitForSelector('#jarPullButton:enabled');
    assert.equal(await letters.count(), 2);
    const draws = new Set();
    for (const target of ['#jarObject', '#jarPullButton']) {
        await page.click(target);
        await page.waitForSelector('#jarRevealModal[open]');
        draws.add(await page.textContent('#jarRevealMessage'));
        assert.equal(await page.locator('#jarRevealMessage b').count(), 0);
        await page.click('#jarReturnButton');
        await page.waitForSelector('#jarPullButton:enabled');
        assert.equal(await page.locator('#jarLetters use[style*="hidden"]').count(), 0);
    }
    assert.equal(draws.size, 2);
    await page.emulateMedia({reducedMotion:'reduce'});
    await page.setViewportSize({width:320,height:640});
    await page.click('#jarWriteButton');
    await page.fill('#jarMessage','x'.repeat(600));
    await submit();
    await page.waitForSelector('#jarPullButton:enabled');
    await page.click('#jarPullButton');
    await page.waitForSelector('#jarRevealModal[open]');
    assert.equal((await page.textContent('#jarRevealMessage')).length, 600);
    assert(await page.locator('#jarRevealModal').evaluate(el => el.scrollWidth <= el.clientWidth));
    await page.keyboard.press('Escape');
    await page.waitForSelector('#jarPullButton:enabled');
    await page.click('.jar-history-open');
    assert.equal(await page.locator('.jar-history-card').count(), 3);
    assert(await page.evaluate(() => document.body.scrollWidth <= innerWidth));
    await page.locator('.jar-delete-button').first().click();
    await page.getByRole('button', {name:'Remove note'}).click();
    await page.getByText('2 notes', {exact:true}).waitFor();
    await page.click('.jar-history-open');
    assert.equal(await letters.count(), 2);
    assert.deepEqual(errors, []);
}

(async () => {
    const browser = await chromium.launch({executablePath:process.env.CHROME_PATH});
    try {
        await exercise(browser);
        console.log('PASS Jar creation, retry, draft, animation, draw cycle, reduced motion, long text and history');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
