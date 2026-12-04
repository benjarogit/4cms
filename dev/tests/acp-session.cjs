// Run against the existing local development site with playwright-core available.
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");

const base = "http://4cms.localhost:8411/admin/";
const credentials = Object.fromEntries(fs.readFileSync(path.join(__dirname, "../../.local/baseline-admin.txt"), "utf8")
    .trim().split("\n").map(line => line.split(/: (.*)/s, 2)));

async function signIn(page, lang) {
    await page.goto(base + "index.php?l=" + lang);
    assert.equal(new URL(page.url()).origin, new URL(base).origin);
    assert.equal(await page.locator(".fourcms-page-search").count(), 0);
    const action = await page.locator("[name=loginusername]").evaluate(field => new URL(field.form.getAttribute("action"), document.baseURI).href);
    assert.equal(new URL(action).origin, new URL(base).origin);
    await page.fill("[name=loginusername]", credentials.User);
    await page.fill("[name=loginpassword]", credentials.Password);
    await page.press("[name=loginpassword]", "Enter");
    await page.waitForSelector(".fourcms-acp-sidebar");
}

async function closeAccountPage(page) {
    try {
        if (await page.locator(".fourcms-acp-drawer[open]").count()) await page.keyboard.press("Escape");
        const logout = page.locator('.fourcms-acp-tools button[name="logout"]');
        if (await logout.count()) {
            // A failed assertion may have left the compact search open.
            const close = page.locator('.fourcms-page-toggle[aria-expanded="true"]');
            if (await close.count()) await close.click();
            await logout.click();
            await page.waitForSelector("[name=loginusername]");
        }
    } finally {
        await page.context().close();
    }
}

module.exports = { base, signIn, closeAccountPage };
