// Contact form: labels, validation, focus order, retained draft and layout.
// Run against the existing local development site with playwright-core available.
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const playwright = require("playwright-core");

const base = "http://4cms.localhost:8411/";
const credentials = Object.fromEntries(fs.readFileSync(path.join(__dirname, "../../.local/baseline-admin.txt"), "utf8")
    .trim().split("\n").map(line => line.split(/: (.*)/s, 2)));

async function signIn(page, lang) {
    await page.goto(base + "login.php?l=" + lang);
    await page.fill("[name=user_name]", credentials.User);
    await page.fill("[name=user_password]", credentials.Password);
    await Promise.all([page.waitForURL(url => !/login\.php/.test(url.pathname)), page.press("[name=user_password]", "Enter")]);
}

async function openContactForm(page, lang) {
    await page.goto(base + "member.php?action=showprofile&user_id=1&l=" + lang);
    const link = page.locator('a[href*="action=mailform"]').first();
    assert.equal(await link.count(), 1, "the profile offered no contact entry");
    await Promise.all([page.waitForURL(/action=mailform/), link.click()]);
    await page.locator("form.fourcms-profile-mailform").waitFor();
}

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        const cases = [
            { width: 390, lang: "deutsch", scheme: "dark" },
            { width: 1440, lang: "english", scheme: "light" },
            { width: 1440, lang: "english", scheme: "dark", focus: true },
        ];
        for (const item of cases) {
            const context = await browser.newContext({
                viewport: { width: item.width, height: 900 },
                colorScheme: item.scheme,
            });
            const page = await context.newPage();
            page.setDefaultTimeout(8000);
            const tag = `${engine} ${item.width} ${item.lang} ${item.scheme}`;
            try {
                await signIn(page, item.lang);
                await openContactForm(page, item.lang);
                assert.equal(await page.locator("html.dark").count(), item.scheme === "dark" ? 1 : 0, `${tag}: theme mismatch`);

                const form = page.locator("form.fourcms-profile-mailform");
                const headingId = await form.getAttribute("aria-labelledby");
                assert(headingId && await page.locator("#" + headingId).count() === 1, `${tag}: no form heading`);
                for (const name of ["subject", "message"]) {
                    const labels = await page.locator(`[name=${name}]`)
                        .evaluate(el => Array.from(el.labels, label => label.textContent.trim()));
                    assert(labels.length === 1 && labels[0].length > 0, `${tag}: ${name} has no label`);
                }
                assert.equal(await page.locator("form.fourcms-profile-mailform [type=submit]").count(), 1,
                    `${tag}: submit missing`);
                assert.match(await page.locator("form.fourcms-profile-mailform").innerText(), /E-Mail|email/i,
                    `${tag}: reply notice missing`);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                assert(overflow <= 1, `${tag}: horizontal overflow of ${overflow}px`);

                if (item.focus) {
                    await page.fill("[name=subject]", "Kontaktfokus QA");
                    await page.focus("[name=subject]");
                    await page.keyboard.press("Tab");
                    assert.equal(await page.evaluate(() => document.activeElement.name), "message",
                        `${tag}: tab order skips the message field`);

                    // Bypass native validation to reach the server-side field notice.
                    await Promise.all([page.waitForNavigation(), page.evaluate(() => document.querySelector("form.fourcms-profile-mailform").submit())]);
                    const notice = page.locator(".fourcms-gallery-message");
                    assert.equal((await notice.innerText()).trim(), "Please fill out all fields!", `${tag}: no field notice`);
                    assert.equal(await notice.getAttribute("role"), "status", `${tag}: notice is not announced`);
                    assert.equal(await page.locator("[name=subject]").inputValue(), "Kontaktfokus QA",
                        `${tag}: draft was not kept`);

                    // Native validation blocks an empty message before posting.
                    const before = page.url();
                    await page.click("form.fourcms-profile-mailform [type=submit]");
                    assert.equal(await page.evaluate(() => document.querySelector("[name=message]").matches(":invalid")), true,
                        `${tag}: empty message was not blocked`);
                    await new Promise(resolve => setTimeout(resolve, 400));
                    assert.equal(page.url(), before, `${tag}: invalid form navigated away`);
                }
            } finally {
                await context.close();
            }
        }
        console.log(`${engine} contact form labels, validation, focus order and layout passed`);
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(error => { console.error(error.message); process.exitCode = 1; });
