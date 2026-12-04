// Exercise the live local demo without saving media or changing the catalogue.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn, closeAccountPage } = require("./acp-session.cjs");
const engine = process.env.BROWSER || "chromium";

async function check(browser, width, language, javaScriptEnabled) {
    const page = await browser.newPage({
        viewport: { width, height: 900 },
        colorScheme: width > 400 ? "dark" : "light",
        javaScriptEnabled,
    });
    page.setDefaultTimeout(6000);
    try {
        await signIn(page, language);
        await page.goto(base + "images.php?action=addimages&l=" + language);
        await page.locator("#image-create-count").selectOption("3");
        await page.locator('form[method="get"]:has(#image-create-count) button').click();
        await page.waitForURL(/num_newimages=3.*#image-create-batch$/);
        const heading = page.locator("#image-create-batch-title");
        const indexPanel = page.locator("#image-create-batch");
        const batch = page.locator("[data-image-create-batch]");
        const panels = batch.locator("[data-image-create-entry]");
        const tabs = batch.locator("[data-image-create-tabs] a");
        assert.equal(await heading.locator(".badge").textContent(), "3");
        assert.equal(await panels.count(), 3);
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        await indexPanel.waitFor({ state: "visible" });
        await page.waitForFunction(() => {
            const index = document.querySelector("#image-create-batch").getBoundingClientRect();
            const header = document.querySelector(".fourcms-acp-top");
            const behind = getComputedStyle(header).position === "sticky" ? header.getBoundingClientRect().bottom : 0;
            return index.top >= behind - 1 && index.bottom <= innerHeight;
        });
        if (!javaScriptEnabled) {
            assert.equal(await batch.locator("[data-image-create-entry]:visible").count(), 3);
            await tabs.nth(1).press("Enter");
            await page.waitForURL(/#image-create-entry-2$/);
            await page.waitForFunction(() => {
                const panel = document.getElementById("image-create-entry-2");
                const box = panel.getBoundingClientRect();
                return box.top < innerHeight && box.bottom > 0;
            });
            return;
        }

        await page.waitForFunction(() => document.activeElement.id === "image-create-batch");
        assert.equal(await batch.locator('[role="tabpanel"]:visible').count(), 1);
        assert.equal(await tabs.first().getAttribute("aria-selected"), "true");
        const field = name => batch.locator('[name="' + name + '"]');
        await field("image_name_1").fill("Unsaved first image");
        const category = await field("cat_id_1").locator("option").evaluateAll(options => options.find(option => option.value).value);
        await field("cat_id_1").selectOption(category);
        await field("file_1").setInputFiles({ name: "fixture.png", mimeType: "image/png", buffer: Buffer.from([0]) });
        await tabs.first().press("ArrowRight");
        assert.equal(await tabs.nth(1).getAttribute("aria-selected"), "true");
        assert.equal(await tabs.nth(1).evaluate(el => el === document.activeElement), true);
        await page.waitForFunction(() => {
            const list = document.querySelector("[data-image-create-tabs]");
            const active = list.querySelector('[aria-selected="true"]');
            const inactive = list.querySelector('[aria-selected="false"]');
            return getComputedStyle(active).backgroundColor !== getComputedStyle(inactive).backgroundColor;
        });
        if (process.env.ACP_SCREENSHOTS) {
            await page.screenshot({path: process.env.ACP_SCREENSHOTS + "/batch-" + engine + "-" + width + ".png"});
        }
        await field("image_name_2").fill("Unsaved second image");
        await tabs.nth(1).press("Home");
        assert.equal(await field("image_name_1").inputValue(), "Unsaved first image");
        assert.equal(await field("file_1").evaluate(el => el.files[0].name), "fixture.png");
        await tabs.first().press("End");
        assert.equal(await tabs.last().getAttribute("aria-selected"), "true");
        // The second entry has a missing category. The third is also incomplete.
        // Native validation must return to the first invalid field before any POST.
        const posts = [];
        await page.route(/action=saveimages/, route => {
            posts.push(route.request().url());
            return route.abort();
        });
        await batch.locator('button[type="submit"]').click();
        assert.equal(posts.length, 0);
        assert.equal(await tabs.nth(1).getAttribute("aria-selected"), "true");
        assert.equal(await field("cat_id_2").evaluate(el => el === document.activeElement), true);
        assert.equal(await field("image_name_2").inputValue(), "Unsaved second image");
    } finally {
        await page.setViewportSize({ width: 1440, height: 900 });
        await closeAccountPage(page);
    }
}

(async () => {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        await check(browser, 1440, "deutsch", true);
        await check(browser, 320, "english", true);
        await check(browser, 390, "spanish", false);
        console.log(engine, "batch heading, retained file, keyboard navigation, validation and native index passed");
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
