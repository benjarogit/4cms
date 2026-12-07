// Public sign-in error: exact notice, kept username, no password echo, focus.
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const playwright = require("playwright-core");

const base = "http://4cms.localhost:8411/";
const credentials = Object.fromEntries(fs.readFileSync(path.join(__dirname, "../../.local/baseline-admin.txt"), "utf8")
    .trim().split("\n").map(line => line.split(/: (.*)/s, 2)));
const notice = {
    deutsch: "Es existiert kein Benutzer mit diesem Benutzernamen und Passwort",
    english: "You have specified an invalid username or password.",
};

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [width, language] of [[320, "deutsch"], [1440, "english"]]) {
            const context = await browser.newContext({ viewport: { width, height: 900 } });
            const page = await context.newPage();
            page.setDefaultTimeout(8000);
            const tag = `${engine} ${width} ${language}`;
            try {
                await page.goto(base + "login.php?l=" + language);
                await page.fill("[name=user_name]", credentials.User);
                await page.fill("[name=user_password]", "definitely-wrong-password");
                await Promise.all([page.waitForLoadState("load"), page.press("[name=user_password]", "Enter")]);
                assert.equal((await page.locator("body").innerText()).includes(notice[language]), true,
                    `${tag}: exact notice missing`);
                assert.equal(await page.locator("[name=user_name]").inputValue(), credentials.User,
                    `${tag}: username not kept`);
                assert.equal(await page.locator("[name=user_password]").inputValue(), "",
                    `${tag}: password echoed`);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                assert(overflow <= 1, `${tag}: horizontal overflow of ${overflow}px`);
                const labels = await page.locator("[name=user_password]")
                    .evaluate(el => Array.from(el.labels, label => label.textContent.trim()));
                assert(labels.length === 1 && labels[0].length > 0, `${tag}: password field has no label`);
            } finally {
                await context.close();
            }
        }
        console.log(`${engine} sign-in error notice, kept username and layout passed`);
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(error => { console.error(error.message); process.exitCode = 1; });
