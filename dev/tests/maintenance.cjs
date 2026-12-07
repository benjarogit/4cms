// ACP maintenance page: widths, themes, keyboard run and feedback.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn } = require("./acp-session.cjs");

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [width, language] of [[320, "deutsch"], [1440, "english"]]) {
            const page = await browser.newPage({ viewport: { width, height: 900 } });
            page.setDefaultTimeout(6000);
            try {
                await signIn(page, language);
                await page.goto(base + "fourcms-admin-maintenance.php?l=" + language);
                await page.getByRole("heading", { name: /Wartung|Maintenance/ }).waitFor();
                const jobs = page.locator("tbody tr");
                assert(await jobs.count() >= 2, `${engine} ${width}: jobs missing`);
                const appearance = page.locator("select[data-acp-theme]");
                assert.equal(await appearance.count(), 1, `${engine} ${width}: theme control missing`);
                for (const value of ["system", "light", "dark"]) {
                    await appearance.selectOption(value);
                    await page.waitForTimeout(150);
                    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true,
                        `${engine} ${width} ${value}: horizontal overflow`);
                }
                const run = page.getByRole("button", { name: /Jetzt ausführen|Run now/ }).first();
                await run.focus();
                assert(await run.evaluate(button => button === document.activeElement), `${engine} ${width}: run button not focusable`);
                await page.keyboard.press("Enter");
                await page.getByText(/Auftrag ausgeführt|Job finished/).waitFor();
                assert.equal(await page.locator('p[role="status"].alert-success').count(), 1,
                    `${engine} ${width}: success feedback missing`);
                const token = page.locator("code");
                assert.match(await token.first().innerText(), /^[a-f0-9]{48}$/, `${engine} ${width}: token malformed`);
            } finally {
                await page.close();
            }
        }
        console.log(`${engine} maintenance page 320/1440, system/light/dark, keyboard run passed`);
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(error => { console.error(error.message); process.exitCode = 1; });
