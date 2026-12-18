// Playwright와 Chrome이 설치된 환경에서 FRONT_URL을 지정해 실행한다. 회원 정보를 전송하지 않는다.
const assert = require('node:assert/strict');
const { chromium } = require('playwright');

async function run() {
    const origin = new URL(process.env.FRONT_URL).origin;
    const args = process.env.CHROME_HOST_RULES ? ['--host-resolver-rules=' + process.env.CHROME_HOST_RULES] : [];
    const browser = await chromium.launch({ channel: 'chrome', args });
    try {
        for (const width of [390, 1366]) {
            const page = await browser.newPage({ viewport: { width, height: 844 } });
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            page.on('response', response => {
                if (response.status() >= 400) errors.push(response.status() + ' ' + new URL(response.url()).pathname);
            });
            await page.goto(origin + '/subscription-information');
            await page.locator('a[href$="/seller/register"]').click();
            await page.waitForLoadState('load');
            assert.deepEqual(errors, []);
            assert.equal(page.url(), origin + '/member/login');
            assert.ok(await page.getByText('판매자 등록은 회원 로그인 후', { exact: false }).isVisible());
            assert.ok(await page.locator('input[name="login_id"]').isVisible());
            await page.locator('a[href$="/register/member"]:visible').first().click();
            await page.waitForLoadState('load');
            assert.equal(page.url(), origin + '/register/member');
            assert.ok(await page.locator('input[name="username"]').isVisible());
            assert.deepEqual(errors, []);
            console.log(width, '가입안내 → 판매자 등록 → 로그인 → 회원가입 통과');
            await page.close();
        }
    } finally {
        await browser.close();
    }
}

run().catch(error => { console.error(error); process.exitCode = 1; });
