// Run against the existing local development site with playwright-core available.
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const playwright = require("playwright-core");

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

async function check(browser, lang, label, scheme) {
    const page = await browser.newPage({ colorScheme: scheme });
    page.setDefaultTimeout(5000);
    const errors = [];
    page.on("pageerror", error => errors.push(error.name));
    try {
        await signIn(page, lang);
        const input = page.getByRole("searchbox", { name: label, exact: true });
        const toggle = page.locator(".fourcms-page-toggle");
        const panel = page.locator(".fourcms-page-results");
        const links = panel.locator("a");
        const destination = page.locator('.fourcms-acp-sidebar a[href*="categories.php?action=modifycats"]');
        const name = (await destination.textContent()).trim();
        const expected = await destination.getAttribute("href");
        const group = (await destination.evaluate(a => a.closest("details").querySelector("summary").textContent)).trim();
        for (const width of [320, 390, 768, 979, 980, 1440]) {
            await page.setViewportSize({ width, height: 720 });
            const compact = width < 980;
            await toggle.waitFor({ state: compact ? "visible" : "hidden" });
            assert.equal(await toggle.isVisible(), compact);
            if (compact) {
                assert.equal(await input.count(), 0);
                await toggle.click();
                assert(await input.evaluate(e => e === document.activeElement));
            }
            await input.fill("zz-no-such-page");
            assert.equal(await links.count(), 0);
            assert(await panel.locator("[role=status]").isVisible());
            await input.fill(group + " " + name);
            assert.equal(await links.first().getAttribute("href"), new URL(expected, page.url()).href);
            assert((await links.first().locator("small").textContent()).includes(group));
            assert(await panel.evaluate(e => {
                const rect = e.getBoundingClientRect();
                return rect.left >= 0 && rect.right <= innerWidth && e.scrollWidth <= e.clientWidth;
            }));
            await input.press("ArrowDown");
            assert(await links.first().evaluate(e => e === document.activeElement));
            await page.keyboard.press("Escape");
            assert(!await panel.isVisible());
            assert(await (compact ? toggle : input).evaluate(e => e === document.activeElement));
            if (compact) {
                await toggle.click();
                await input.press("Shift+Tab");
                assert(await toggle.evaluate(e => e === document.activeElement));
                await toggle.press("Escape");
                assert.equal(await toggle.getAttribute("aria-expanded"), "false");
                assert(await page.locator(".fourcms-acp-brand").isVisible());
            } else {
                await input.fill("");
                await input.blur();
            }
        }
        // Every returned destination must already exist in the signed-in menu.
        // Check all labels, including plugin routes and settings subsections.
        assert(await page.evaluate(() => {
            const nav = [...document.querySelectorAll(".fourcms-acp-sidebar a.fourcms-acp-link")];
            const field = document.querySelector(".fourcms-page-search input");
            return nav.length > 0 && nav.every(link => {
                field.value = link.textContent.trim();
                field.dispatchEvent(new Event("input"));
                const matches = [...document.querySelectorAll(".fourcms-page-results a")];
                return matches.some(a => a.href === link.href)
                    && matches.every(a => nav.some(original => original.href === a.href));
            });
        }));
        await input.fill(group);
        await input.press("ArrowDown");
        await page.keyboard.press("ArrowDown");
        const second = links.nth(1);
        assert(await second.evaluate(e => e === document.activeElement));
        await page.setViewportSize({ width: 390, height: 720 });
        await toggle.waitFor({ state: "visible" });
        assert.equal(await toggle.getAttribute("aria-expanded"), "true");
        assert(await second.evaluate(e => e === document.activeElement));
        await page.setViewportSize({ width: 1440, height: 720 });
        await toggle.waitFor({ state: "hidden" });
        assert(await second.evaluate(e => e === document.activeElement));
        await input.fill(name);
        await input.press("Enter");
        assert(await links.first().evaluate(e => e === document.activeElement));
        await page.keyboard.press("Enter");
        await page.waitForURL(url => url.pathname.endsWith("/categories.php") && url.searchParams.get("action") === "modifycats");
        assert.deepEqual(errors, []);
        console.log(lang, scheme, "navigation, focus, resizing and category destination passed");
    } finally {
        await closeAccountPage(page);
    }
}

(async () => {
    const engine = process.env.BROWSER || "chromium";
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [lang, label] of [["deutsch", "Verwaltungsseite suchen"], ["english", "Find an admin page"], ["spanish", "Buscar en la administración"]]) {
            for (const scheme of ["light", "dark"]) await check(browser, lang, label, scheme);
        }
        const page = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 320, height: 720 } });
        page.setDefaultTimeout(5000);
        try {
            await signIn(page, "deutsch");
            assert.equal(await page.locator(".fourcms-page-search").count(), 0);
            const target = page.locator('.fourcms-acp-sidebar a[href*="categories.php?action=modifycats"]');
            await target.locator("xpath=ancestor::details[1]/summary").click();
            await target.click();
            await page.waitForURL(url => url.pathname.endsWith("/categories.php"));
            console.log(engine, "server navigation remains available without scripts");
        } finally {
            await closeAccountPage(page);
        }
    } finally {
        await browser.close();
    }
})().catch(error => {
    // Keep local account values and session URLs out of test output.
    console.error(error.name, error.stack?.match(/acp-page-search\.cjs:\d+:\d+/g));
    process.exitCode = 1;
});
