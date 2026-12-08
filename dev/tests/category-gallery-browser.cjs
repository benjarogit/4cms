// Verify the approved category gallery presentation without changing demo data.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base: adminBase, signIn, closeAccountPage } = require("./acp-session.cjs");

const galleryBase = adminBase.replace(/admin\/$/, "");
const categoryUrl = id => galleryBase + `categories.php?cat_id=${id}&l=deutsch`;

async function categoryChecks(page, width, theme, system) {
    await page.setViewportSize({ width, height: 900 });
    await page.emulateMedia({ colorScheme: system });
    await page.goto(galleryBase + "?l=deutsch");
    await page.waitForSelector(".fourcms-gallery-category-nav .fourcms-gallery-category-tree", { state: "attached" });
    assert.equal(await page.locator('form[name="jumpbox"]').count(), 0,
        "The homepage should not repeat category navigation in a full-path chooser.");
    assert.ok(await page.locator(".fourcms-gallery-category").count() > 0,
        "Removing the chooser must leave the contextual homepage category cards.");
    assert.equal(await page.locator("#fourcms-home-page-size button").innerText(), "Für Listen übernehmen",
        "The independent homepage page-size control must remain.");
    await page.goto(galleryBase + "search.php?l=deutsch");
    const chooser = page.locator("#fourcms-search-album");
    await chooser.waitFor({ state: "visible" });
    const optionLabels = await chooser.locator("option").allTextContents();
    assert.equal(await page.locator('form[name="jumpbox"]').count(), 0,
        "Search should use its labeled album field, not a second generic chooser.");
    assert.ok(optionLabels.includes("Stadt und Wege › Fernwege › Küstenlicht"),
        "The utility chooser must retain a full path for a duplicate album name.");
    await page.goto(galleryBase + "lightbox.php?l=deutsch");
    const lightboxChooser = page.locator('form[name="jumpbox"]');
    await lightboxChooser.waitFor({ state: "visible" });
    assert.ok((await lightboxChooser.locator("option").allTextContents())
        .includes("Stadt und Wege › Fernwege › Küstenlicht"),
    "The Lightbox utility chooser must keep its full-path destinations.");
    assert.ok(await page.locator(".fourcms-gallery-random").count() > 0,
        "The random-media feature must remain available outside automatic album content.");
    await page.goto(galleryBase + "search.php?l=deutsch");
    await page.goto(categoryUrl(3));
    await page.goto(categoryUrl(3));
    await page.waitForSelector(".fourcms-gallery-category-page");
    const themeControl = page.locator(`input[data-gallery-theme][value="${theme}"]`);
    await themeControl.waitFor({ state: "attached" });
    await themeControl.check();
    const expectedScheme = theme === "system" ? system : theme;
    assert.equal(await page.locator("html").getAttribute("data-fourcms-gallery-mode"), theme);
    assert.equal(await page.locator("html").getAttribute("data-gallery-theme"), expectedScheme);

    const childNames = await page.locator(".fourcms-category-children .fourcms-gallery-category-heading h3 a").allTextContents();
    assert.deepEqual(childNames.map(value => value.trim()).sort(), ["Fernwege", "Nahverkehr"]);
    assert.equal(await page.locator(".fourcms-category-sections").count(), 0,
        "Short category pages should not repeat section headings as jump chips.");
    const labels = await page.locator(".fourcms-category-children .fourcms-gallery-category").evaluateAll(cards =>
        Object.fromEntries(cards.map(card => [
            card.querySelector(".fourcms-gallery-category-heading h3 a").textContent.trim(),
            card.querySelector(".fourcms-gallery-category-count").textContent.trim(),
        ])));
    assert.ok(labels.Fernwege.includes("inkl. Unteralben"),
        "The aggregate count must identify its descendant scope.");
    assert.ok(!labels.Nahverkehr.includes("inkl. Unteralben"),
        "Direct-only counts should not carry an unnecessary descendant label.");
    assert.equal(await page.locator(".fourcms-category-spotlight").count(), 0);
    assert.equal(await page.locator('form[name="jumpbox"]').count(), 0);
    assert.equal(await page.locator(".fourcms-footer-directory").count(), 0);
    assert.equal(await page.locator(".fourcms-footer-credits").count(), 1);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
        `Horizontal overflow at ${width}px on category 3.`);

    await page.locator(".fourcms-category-children .fourcms-gallery-category-heading h3 a")
        .filter({ hasText: "Fernwege" }).click();
    await page.waitForURL(/cat_id=6/);
    assert.equal((await page.locator(".fourcms-category-images .fourcms-gallery-message").innerText()).trim(),
        "Diesem Album sind keine Bilder direkt zugeordnet.");
    assert.ok(await page.locator(".fourcms-category-children .fourcms-gallery-category-heading h3 a")
        .filter({ hasText: "Küstenlicht" }).count());
    assert.equal(await page.locator(".fourcms-category-spotlight").count(), 0);
    assert.equal(await page.locator('form[name="jumpbox"]').count(), 0);

    await page.locator(".fourcms-category-children .fourcms-gallery-category-heading h3 a")
        .filter({ hasText: "Touren in Vorbereitung" }).click();
    await page.waitForURL(/cat_id=8/);
    assert.equal((await page.locator(".fourcms-category-images .fourcms-gallery-message").innerText()).trim(),
        "In dieser Kategorie sind keine Bilder vorhanden.");
    assert.equal(await page.locator(".fourcms-category-spotlight").count(), 0);
    assert.equal(await page.locator('form[name="jumpbox"]').count(), 0);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
        `Horizontal overflow at ${width}px on the empty leaf.`);

    await page.goto(categoryUrl(10));
    await page.waitForSelector(".fourcms-gallery-category-page");
    assert.equal(await page.locator(".fourcms-category-sections a").count(), 2,
        "Long album pages with multiple pages of media should offer section shortcuts.");
    assert.equal(await page.locator(".fourcms-category-spotlight").count(), 0);
    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
        `Horizontal overflow at ${width}px on the long album.`);
}

async function checkTouchAndKeyboard(browser, engine) {
    const mobileOptions = { viewport: { width: 320, height: 900 }, colorScheme: "light" };
    if (engine === "chromium") Object.assign(mobileOptions, { isMobile: true, hasTouch: true });
    const context = await browser.newContext(mobileOptions);
    const page = await context.newPage();
    try {
        await page.goto(categoryUrl(3));
        const activate = locator => engine === "chromium" ? locator.tap() : locator.click();
        await activate(page.locator(".fourcms-gallery-nav > summary"));
        await activate(page.locator(".fourcms-gallery-category-nav > summary"));
        assert.equal(await page.locator(".fourcms-gallery-category-nav").evaluate(node => node.open), true);
        await activate(page.locator(".fourcms-gallery-category-nav a").filter({ hasText: "Fernwege" }).first());
        await page.waitForURL(/cat_id=6/);
        assert.equal((await page.locator("main h1").innerText()).trim(), "Fernwege");
        assert.equal(await page.locator(".fourcms-footer-directory").count(), 0);
    } finally {
        await context.close();
    }

    const keyboardContext = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const keyboard = await keyboardContext.newPage();
    try {
        await keyboard.goto(categoryUrl(3));
        const categoryMenu = keyboard.locator(".fourcms-gallery-category-nav");
        const summary = categoryMenu.locator("> summary");
        await summary.focus();
        await keyboard.keyboard.press("Enter");
        assert.equal(await categoryMenu.evaluate(node => node.open), true);
        const child = categoryMenu.locator("a").filter({ hasText: "Fernwege" }).first();
        await child.focus();
        await keyboard.keyboard.press("Enter");
        await keyboard.waitForURL(/cat_id=6/);
        assert.equal((await keyboard.locator("main h1").innerText()).trim(), "Fernwege");
    } finally {
        await keyboardContext.close();
    }
}

async function checkNoJsAcpFallback(browser, engine) {
    const context = await browser.newContext({
        viewport: { width: 320, height: 900 }, javaScriptEnabled: false,
    });
    const page = await context.newPage();
    try {
        await signIn(page, "deutsch");
        await page.goto(adminBase + "categories.php?action=modifycats");
        await page.locator('li[data-category-id="15"] .fourcms-category-name').click();
        await page.waitForURL(/action=editcat/);
        assert.equal(await page.locator('select[name="cat_parent_id"]').count(), 1);
        assert.equal(await page.locator('select[name="cat_position"]').count(), 1,
            "The category editor must remain a native position-change fallback without scripts.");
        console.log(`${engine} 320px no-JavaScript ACP: native parent and position fields remain available`);
    } finally {
        await closeAccountPage(page);
    }
}

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [width, theme, system] of [
            [320, "light", "dark"],
            [768, "dark", "light"],
            [1440, "system", "dark"],
        ]) {
            const context = await browser.newContext({
                viewport: { width, height: 900 },
                isMobile: engine === "chromium" && width === 320,
                hasTouch: engine === "chromium" && width === 320,
                colorScheme: system,
            });
            const page = await context.newPage();
            try {
                await categoryChecks(page, width, theme, system);
                console.log(`${engine} ${width}px ${theme}: category counts, empty states, navigation and conditional jumps passed`);
            } finally {
                await context.close();
            }
        }

        const translationContext = await browser.newContext({ viewport: { width: 390, height: 850 } });
        const translationPage = await translationContext.newPage();
        try {
            for (const [language, phrase] of [
                ["english", "including subalbums"],
                ["deutsch", "inkl. Unteralben"],
                ["spanish", "incl. subálbumes"],
            ]) {
                await translationPage.goto(categoryUrl(3).replace("deutsch", language));
                const branchCount = translationPage.locator(".fourcms-category-children .fourcms-gallery-category")
                    .filter({ has: translationPage.locator(".fourcms-gallery-category-heading h3 a", { hasText: "Fernwege" }) })
                    .locator(".fourcms-gallery-category-count");
                assert.ok((await branchCount.innerText()).toLocaleLowerCase().includes(phrase.toLocaleLowerCase()),
                    `The ${language} card count does not explain its descendant scope.`);
            }
        } finally {
            await translationContext.close();
        }

        const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: "light" });
        const page = await context.newPage();
        try {
            await signIn(page, "deutsch");
            await page.goto(categoryUrl(3));
            const childNames = await page.locator(".fourcms-category-children .fourcms-gallery-category-heading h3 a").allTextContents();
            assert.ok(childNames.some(value => value.trim() === "Interne Auswahl"),
                "The administrator should still see the restricted child category.");
            assert.equal(await page.locator(".fourcms-footer-directory").count(), 0);
            assert.equal(await page.locator(".fourcms-footer-credits").count(), 1);
            console.log(`${engine} administrator: restricted child remains visible; footer credits remain`);
        } finally {
            await closeAccountPage(page);
        }

        const noJsContext = await browser.newContext({
            viewport: { width: 320, height: 900 }, javaScriptEnabled: false, isMobile: true, hasTouch: true,
        });
        const noJs = await noJsContext.newPage();
        try {
            await noJs.goto(galleryBase + "?l=deutsch");
            assert.equal(await noJs.locator('form[name="jumpbox"]').count(), 0);
            assert.ok(await noJs.locator(".fourcms-gallery-category-nav .fourcms-gallery-category-tree a").count());
            assert.ok(await noJs.locator(".fourcms-gallery-category").count() > 0);
            assert.equal(await noJs.locator(".fourcms-footer-directory").count(), 0);
            await noJs.goto(galleryBase + "search.php?l=deutsch");
            const utilityChooser = noJs.locator("#fourcms-search-album");
            assert.equal(await utilityChooser.count(), 1);
            assert.equal(await noJs.locator('form[name="jumpbox"]').count(), 0);
            assert.ok((await utilityChooser.locator("option").allTextContents())
                .includes("Stadt und Wege › Fernwege › Küstenlicht"));
            await noJs.goto(galleryBase + "lightbox.php?l=deutsch");
            const lightboxChooser = noJs.locator('form[name="jumpbox"]');
            assert.equal(await lightboxChooser.count(), 1);
            assert.ok((await lightboxChooser.locator("option").allTextContents())
                .includes("Stadt und Wege › Fernwege › Küstenlicht"));
            await noJs.goto(categoryUrl(10));
            assert.equal(await noJs.locator(".fourcms-gallery-category-page").count(), 1);
            assert.equal(await noJs.locator(".fourcms-category-sections a").count(), 2);
            assert.equal(await noJs.locator(".fourcms-gallery-category-nav .fourcms-gallery-category-tree a").count() > 0, true);
            assert.equal(await noJs.locator(".fourcms-footer-directory").count(), 0);
            assert.equal(await noJs.locator(".fourcms-footer-credits").count(), 1);
            assert.ok(await noJs.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
            console.log(`${engine} 320px no-JavaScript: navigation, long-list anchors and protected credits passed`);
        } finally {
            await noJsContext.close();
        }

        await checkTouchAndKeyboard(browser, engine);
        await checkNoJsAcpFallback(browser, engine);
    } finally {
        await browser.close();
    }
}

check(process.argv[2] || "chromium").catch(error => {
    console.error(error.stack || error.message);
    process.exitCode = 1;
});
