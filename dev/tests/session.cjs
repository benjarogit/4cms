// ACP logout: confirmation, redirect, signed-out access.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn } = require("./acp-session.cjs");

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [width, language, label] of [[320, "deutsch", /Abmelden/], [1440, "english", /Log Out/]]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } });
            page.setDefaultTimeout(6000);
            try {
                await signIn(page, language);
                await page.goto(base + "home.php?l=" + language);
                assert.equal(await page.locator(".fourcms-acp-sidebar").count(), 1, `${engine} ${width}: no ACP session`);
                await page.getByRole("button", { name: label }).first().click();
                await page.waitForURL(/index\.php/, { timeout: 8000 });
                await page.goto(base + "home.php?l=" + language);
                assert.equal(await page.locator(".fourcms-acp-sidebar").count(), 0, `${engine} ${width}: ACP still reachable`);
                assert.equal(await page.locator('input[type="password"]').count() >= 1, true, `${engine} ${width}: no login form`);
            } finally {
                await page.close();
            }
        }
        console.log(`${engine} ACP logout, redirect and signed-out access passed`);
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(error => { console.error(error.message); process.exitCode = 1; });
