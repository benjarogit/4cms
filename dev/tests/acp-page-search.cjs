// Run against the existing local development site with playwright-core available.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn, closeAccountPage } = require("./acp-session.cjs");

async function checkSettingsKeyboard(browser, width) {
    const page = await browser.newPage({ viewport: { width, height: 720 } });
    page.setDefaultTimeout(5000);
    try {
        await signIn(page, "deutsch");
        await page.goto(base + "settings.php?action=modifysettings&l=deutsch");
        const query = page.locator("#settings-query");
        const matches = page.locator("#settings-matches li:not([hidden]) a");
        const focused = () => page.evaluate(() => document.activeElement?.getAttribute("href") ??
            document.activeElement?.id);

        await query.fill("smtp");
        assert(await matches.count() > 2);
        const first = await matches.nth(0).getAttribute("href");
        const second = await matches.nth(1).getAttribute("href");
        await query.press("ArrowDown");
        assert.equal(await focused(), first);
        await page.keyboard.press("ArrowDown");
        assert.equal(await focused(), second);
        await page.keyboard.press("ArrowUp");
        assert.equal(await focused(), first);
        await page.keyboard.press("ArrowUp");
        assert.equal(await focused(), "settings-query");
        await page.keyboard.press("Enter");
        await page.keyboard.press("Escape");
        assert.equal(await focused(), "settings-query");
        assert.equal(await query.inputValue(), "");
        assert(!await page.locator("#settings-matches").isVisible());

        await query.fill("smtp");
        await query.press("ArrowDown");
        assert.equal(await focused(), "#settings-use_smtp");
        await page.keyboard.press("Enter");
        await page.waitForFunction(() => document.activeElement.matches("#settings-use_smtp input:checked"));

        await query.fill("auto thumbnail quality");
        assert.equal(await matches.count(), 1);
        await query.press("ArrowDown");
        const remote = await matches.first().getAttribute("href");
        await page.keyboard.press("ArrowDown");
        assert.equal(await focused(), remote);
        await page.keyboard.press("Enter");
        await page.waitForURL(url => url.searchParams.get("section") === "uploads" &&
            url.searchParams.get("l") === "deutsch" && url.hash === "#settings-auto_thumbnail_quality");
        await page.waitForFunction(() => document.activeElement.id === "settings-auto_thumbnail_quality");
        console.log(width, "settings finder skips filtered entries and focuses local and remote controls");
    } finally {
        await closeAccountPage(page);
    }
}

async function checkDesktopCurrentNavigation(browser) {
    const page = await browser.newPage({ viewport: { width: 1080, height: 360 } });
    page.setDefaultTimeout(5000);
    try {
        await signIn(page, "deutsch");
        await page.goto(base + "settings.php?action=modifysettings&section=accounts&l=deutsch");
        const nav = page.locator(".fourcms-acp-sidebar nav");
        const active = nav.locator('a[aria-current="page"]');
        assert.match((await active.getAttribute("href")) ?? "", /section=accounts/);
        assert(await active.evaluate(link => {
            const nav = link.closest("nav");
            const viewport = nav.getBoundingClientRect();
            const entry = link.getBoundingClientRect();
            return entry.top >= viewport.top && entry.bottom <= viewport.bottom && nav.scrollTop > 0;
        }));
        assert.equal(await page.evaluate(() => window.scrollY), 0);
        assert(!await active.evaluate(link => document.activeElement === link));
        const navOffset = await nav.evaluate(el => {
            const previous = el.scrollTop;
            el.scrollTop = 0;
            return previous;
        });
        await page.locator(".fourcms-acp-main").evaluate(el => { el.style.minHeight = "100rem"; });
        await page.evaluate(() => window.scrollTo({ top: 500, behavior: "instant" }));
        await page.waitForFunction(() => window.scrollY > 400);
        assert.equal(await nav.evaluate(el => el.scrollTop), 0);
        const pageOffset = await page.evaluate(() => window.scrollY);
        await nav.evaluate((el, offset) => { el.scrollTop = offset; }, navOffset);
        await active.evaluate(link => link.focus({ preventScroll: true }));
        await page.setViewportSize({ width: 390, height: 360 });
        const toggle = page.locator(".fourcms-acp-menu");
        await page.waitForFunction(() => document.activeElement.matches(".fourcms-acp-menu"));
        assert.equal(await page.evaluate(() => window.scrollY), pageOffset);
        await toggle.press("Enter");
        await page.locator(".fourcms-acp-drawer[open]").waitFor();
        await active.evaluate(link => link.focus({ preventScroll: true }));
        await page.setViewportSize({ width: 1080, height: 360 });
        await page.waitForFunction(() => document.activeElement.matches('.fourcms-acp-sidebar a[aria-current="page"]'));
        assert.equal(await page.evaluate(() => window.scrollY), pageOffset);
        assert(await active.evaluate(link => {
            const viewport = link.closest("nav").getBoundingClientRect();
            const entry = link.getBoundingClientRect();
            return entry.top >= viewport.top && entry.bottom <= viewport.bottom;
        }));
        console.log("Active desktop route and responsive focus preserve the page offset");
    } finally {
        await closeAccountPage(page);
    }
}

async function checkScrolledNavigation(browser, viewport, javaScriptEnabled) {
    const page = await browser.newPage({ viewport, javaScriptEnabled });
    page.setDefaultTimeout(5000);
    const compact = viewport.width < 980;
    try {
        await signIn(page, "deutsch");
        await page.goto(base + "categories.php?action=modifycats&l=deutsch");
        // Keep the scenario independent of how many categories the demo contains.
        await page.locator(".fourcms-acp-main").evaluate(element => { element.style.minHeight = "120rem"; });
        const sidebar = page.locator(".fourcms-acp-sidebar");
        const nav = sidebar.locator("nav");
        const link = nav.locator('a[href*="validateimages.php?action=validateimages"]');
        const group = link.locator("xpath=ancestor::details[1]/summary");
        const scroll = () => page.evaluate(() => window.scrollY);
        const clickInView = async target => {
            const box = await target.boundingBox();
            assert(box && box.y >= 0 && box.y + box.height <= viewport.height);
            await page.mouse.click(box.x + box.width / 2, box.y + box.height / 2);
        };

        await page.evaluate(() => window.scrollTo({ top: 800, behavior: "instant" }));
        const before = await scroll();
        assert(before >= 600);
        if (compact) {
            const trigger = sidebar.locator(".fourcms-acp-menu");
            const box = await sidebar.boundingBox();
            assert(box && Math.abs(box.y) <= 1);
            await clickInView(trigger);
            await sidebar.locator(".fourcms-acp-drawer[open]").waitFor();
            assert.equal(await scroll(), before);
        } else {
            const header = await page.locator(".fourcms-acp-top").boundingBox();
            const box = await nav.boundingBox();
            assert(header && box && Math.abs(box.y - header.y - header.height) <= 1);
        }
        if (viewport.height === 480) {
            await nav.evaluate(element => { element.scrollTop = element.scrollHeight; });
            assert(await nav.evaluate(element => element.scrollTop > 0));
            assert.equal(await scroll(), before);
        }
        await clickInView(group);
        assert.equal(await group.evaluate(element => element.parentElement.open), true);
        assert.equal(await scroll(), before);
        // Check the destination using pointer coordinates, without implicit page scrolling.
        await clickInView(link);
        await page.waitForURL(url => url.pathname.endsWith("/validateimages.php"));
        console.log(viewport.width, viewport.height, javaScriptEnabled ? "enhanced" : "native", "scrolled navigation passed");
    } finally {
        await closeAccountPage(page);
    }
}

async function checkDrawer(page, lang, scheme) {
    const trigger = page.locator(".fourcms-acp-menu");
    const drawer = page.locator(".fourcms-acp-drawer");
    const close = drawer.locator("button");
    const main = page.locator(".fourcms-acp-main");
    const current = drawer.locator('a[aria-current]').first();
    const focused = element => element === document.activeElement;
    await page.setViewportSize({ width: 320, height: 480 });
    await trigger.waitFor();
    const top = (await main.boundingBox()).y;
    await trigger.press("Enter");
    await close.waitFor();
    assert(await close.evaluate(focused));
    assert(await drawer.evaluate(d => d.matches(":modal") && d.scrollWidth <= d.clientWidth));
    assert.equal((await main.boundingBox()).y, top);
    await page.keyboard.press("Tab");
    // Firefox includes the scrollable navigation region in the tab order.
    if (await drawer.locator("nav").evaluate(focused)) await page.keyboard.press("Tab");
    assert(await drawer.locator(".fourcms-acp-overview").first().evaluate(focused),
        "drawer focus: " + await page.evaluate(() => { const a = document.activeElement; return a.tagName + "." + a.className; }));
    const lastGroup = drawer.locator(".fourcms-acp-group > summary").last();
    // The settings navigation lost its standalone pagination section, so use a
    // shorter viewport to keep the scroll-into-view assertion meaningful.
    await page.setViewportSize({ width: 320, height: 360 });
    await lastGroup.focus();
    assert(await drawer.locator("nav").evaluate(nav => nav.scrollTop > 0));
    assert(await close.evaluate(button => button.getBoundingClientRect().top >= 0));
    await current.focus();
    await page.keyboard.press("Escape");
    await drawer.waitFor({ state: "hidden" });
    assert(await trigger.evaluate(focused));
    await trigger.click();
    await close.click();
    assert(await trigger.evaluate(focused));
    await trigger.click();
    await close.waitFor();
    await page.mouse.click(315, 200);
    await drawer.waitFor({ state: "hidden" });
    await page.setViewportSize({ width: 390, height: 720 });
    await trigger.click();
    await close.waitFor();
    if (process.env.DRAWER_CAPTURE && lang === "deutsch" && scheme === "dark") {
        await page.screenshot({ path: process.env.DRAWER_CAPTURE });
    }
    await current.focus();
    await page.setViewportSize({ width: 980, height: 720 });
    await drawer.waitFor({ state: "hidden" });
    assert(await page.locator('.fourcms-acp-sidebar a[aria-current]').first().evaluate(focused));
    assert.equal(await page.locator(".fourcms-acp-sidebar nav").count(), 1);
    await page.setViewportSize({ width: 390, height: 720 });
    await trigger.click();
    await close.waitFor();
    await drawer.evaluate(dialog => dialog.close());
    await page.locator(".fourcms-acp-sidebar:not([open]) > nav").waitFor({ state: "attached" });
    await trigger.click();
    const overview = drawer.locator(".fourcms-acp-overview").first();
    const url = await overview.evaluate(a => a.href);
    await overview.press("Enter");
    await page.waitForURL(url);
}

async function checkDrawerPosition(browser) {
    const page = await browser.newPage({ viewport: { width: 320, height: 395 } });
    page.setDefaultTimeout(5000);
    try {
        await signIn(page, "deutsch");
        await page.goto(base + "settings.php?action=modifysettings&section=appearance&l=deutsch");
        await page.locator(".fourcms-acp-main").evaluate(element => { element.style.minHeight = "120rem"; });
        await page.evaluate(() => window.scrollTo({ top: 800, behavior: "instant" }));
        const pageScroll = () => page.evaluate(() => window.scrollY);
        const before = await pageScroll();
        assert(before >= 600);

        const trigger = page.locator(".fourcms-acp-menu");
        const drawer = page.locator(".fourcms-acp-drawer");
        const nav = drawer.locator("nav");
        const current = nav.locator("a[aria-current]").first();
        await trigger.press("Enter");
        await drawer.waitFor();
        assert(await current.evaluate(link => {
            const entry = link.getBoundingClientRect();
            const viewport = link.closest("nav").getBoundingClientRect();
            return entry.top >= viewport.top && entry.bottom <= viewport.bottom;
        }));
        assert(await drawer.locator("button").evaluate(button => document.activeElement === button));
        assert.equal(await pageScroll(), before);

        const offset = await nav.evaluate(element => {
            element.scrollTop = 48;
            return element.scrollTop;
        });
        assert.equal(offset, 48);
        await page.keyboard.press("Escape");
        await drawer.waitFor({ state: "hidden" });
        assert(await trigger.evaluate(element => document.activeElement === element));
        assert.equal(await pageScroll(), before);
        await trigger.press("Enter");
        await drawer.waitFor();
        assert.equal(await nav.evaluate(element => element.scrollTop), offset);
        assert.equal(await pageScroll(), before);
        await page.keyboard.press("Escape");
        console.log("drawer current-page alignment, focus and restored navigation offset passed");
    } finally {
        await closeAccountPage(page);
    }
}

async function checkDashboard(page, lang, scheme) {
    const dashboard = page.locator(".fourcms-dashboard");
    await dashboard.waitFor();
    const panel = name => dashboard.locator('[data-dashboard-panel="' + name + '"]');
    const expanded = name => panel(name).evaluate(element => element.open);
    const toggle = name => panel(name).locator(":scope > summary").press("Enter");
    assert.equal(await expanded("activity"), false);
    assert.equal(await expanded("storage"), false);
    assert.equal(await expanded("rankings"), true);
    for (const link of await dashboard.locator(".fourcms-dashboard-create a, .fourcms-dashboard-counts a").all()) {
        const href = await link.evaluate(a => a.href);
        assert.equal(await page.locator(".fourcms-acp-sidebar a").evaluateAll(
            (links, target) => links.filter(a => a.href === target).length, href), 1);
    }
    assert.equal(await dashboard.locator(".fourcms-dashboard-counts a").count(), 3);
    for (const width of [320, 390, 979, 980, 1120, 1440]) {
        await page.setViewportSize({ width, height: 900 });
        assert(await dashboard.evaluate(el => el.scrollWidth <= el.clientWidth + 1));
        if (process.env.DASHBOARD_CAPTURE && lang === "deutsch" &&
            ((width === 390 && scheme === "dark") || (width === 1440 && scheme === "light"))) {
            await page.screenshot({ path: process.env.DASHBOARD_CAPTURE + width + ".png", fullPage: true });
        }
    }
    const ranking = dashboard.locator("details.fourcms-dashboard-ranking:not([open])").first();
    if (await ranking.count()) {
        // Pin the element before opening it changes the selector.
        const summary = await ranking.locator("summary").elementHandle();
        await summary.press("Enter");
        assert(await summary.evaluate(el => el.parentElement.querySelector("ol").getClientRects().length > 0));
        await summary.press("Enter");
        await summary.dispose();
    }
    for (const name of ["storage", "activity", "rankings"]) await toggle(name);
    await page.reload();
    await dashboard.waitFor();
    assert(await expanded("storage"));
    assert(await expanded("activity"));
    assert.equal(await expanded("rankings"), false);
    await page.setViewportSize({ width: 320, height: 720 });
    assert(await dashboard.evaluate(el => el.scrollWidth <= el.clientWidth + 1));
    assert(await dashboard.locator(".fourcms-dashboard-review a").isVisible());
    const other = await page.context().newPage();
    try {
        await other.goto(page.url());
        await other.locator(".fourcms-dashboard").waitFor();
        for (const [name, expected] of [["storage", true], ["activity", false], ["rankings", false]]) {
            assert.equal(await other.locator('[data-dashboard-panel="' + name + '"]').evaluate(el => el.open), expected);
        }
        const categories = other.locator('.fourcms-dashboard-counts a[href*="modifycats"]');
        await categories.click();
        await other.waitForURL(url => url.pathname.endsWith("/categories.php"));
    } finally {
        await other.close();
    }
    await toggle("activity");
    await page.evaluate(() => window.scrollTo(0, 0));
}

async function check(browser, lang, label, scheme) {
    const context = await browser.newContext({ colorScheme: scheme });
    const page = await context.newPage();
    page.setDefaultTimeout(5000);
    const errors = [];
    page.on("pageerror", error => errors.push(error.name));
    try {
        await signIn(page, lang);
        await checkDashboard(page, lang, scheme);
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
        await checkDrawer(page, lang, scheme);
        assert.deepEqual(errors, []);
        console.log(lang, scheme, "dashboard, search, drawer, focus, resizing and category destination passed");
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
        await checkDesktopCurrentNavigation(browser);
        await checkSettingsKeyboard(browser, 1080);
        await checkSettingsKeyboard(browser, 320);
        await checkScrolledNavigation(browser, { width: 1440, height: 768 }, true);
        await checkScrolledNavigation(browser, { width: 980, height: 480 }, false);
        await checkScrolledNavigation(browser, { width: 390, height: 720 }, true);
        await checkDrawerPosition(browser);
        const page = await browser.newPage({ javaScriptEnabled: false, viewport: { width: 320, height: 720 } });
        page.setDefaultTimeout(5000);
        try {
            await signIn(page, "deutsch");
            const skip = page.locator(".fourcms-acp-skip");
            await skip.focus();
            await skip.press("Enter");
            const heading = page.locator(".fourcms-acp-title");
            assert(await heading.evaluate(element => {
                const { top, bottom } = element.getBoundingClientRect();
                return top >= 0 && bottom <= innerHeight && element.contains(document.elementFromPoint(
                    element.getBoundingClientRect().left + 1, (top + bottom) / 2));
            }));
            const storage = page.locator('[data-dashboard-panel="storage"]');
            await storage.locator("summary").press("Enter");
            assert(await storage.locator("dl").isVisible());
            assert.equal(await page.locator(".fourcms-page-search").count(), 0);
            const target = page.locator('.fourcms-acp-sidebar a[href*="categories.php?action=modifycats"]');
            await target.locator("xpath=ancestor::details[1]/summary").press("Enter");
            await target.press("Enter");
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
    console.error(error.name, error.message, error.stack?.match(/acp-page-search\.cjs:\d+:\d+/g));
    process.exitCode = 1;
});
