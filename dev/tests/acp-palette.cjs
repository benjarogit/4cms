// ACP appearance: theme choice, persistence across reload, narrow layout.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn } = require("./acp-session.cjs");

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [width, language] of [[320, "deutsch"], [1440, "english"]]) {
            const context = await browser.newContext({ viewport: { width, height: 900 } });
            const page = await context.newPage();
            page.setDefaultTimeout(8000);
            const tag = `${engine} ${width} ${language}`;
            try {
                await signIn(page, language);
                await page.goto(base + "home.php?l=" + language);
                const select = page.locator("select[data-acp-theme]");
                await select.waitFor({ state: "visible" });
                const labels = await select.evaluate(el => Array.from(el.labels, label => label.textContent.trim()));
                assert(labels.length === 1 && labels[0].length > 0, `${tag}: theme select has no label`);

                await select.selectOption("dark");
                assert.equal(await page.evaluate(() => document.documentElement.dataset.bsTheme), "dark",
                    `${tag}: dark theme not applied`);
                await page.reload();
                assert.equal(await page.evaluate(() => document.documentElement.dataset.bsTheme), "dark",
                    `${tag}: dark theme not kept after reload`);

                await select.selectOption("light");
                assert.equal(await page.evaluate(() => document.documentElement.dataset.bsTheme), "light",
                    `${tag}: light theme not applied`);
                await page.reload();
                assert.equal(await page.evaluate(() => document.documentElement.dataset.bsTheme), "light",
                    `${tag}: light theme not kept after reload`);

                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                assert(overflow <= 1, `${tag}: horizontal overflow of ${overflow}px`);
            } finally {
                await context.close();
            }
        }
        console.log(`${engine} ACP theme choice, persistence and narrow layout passed`);
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(error => { console.error(error.message); process.exitCode = 1; });
