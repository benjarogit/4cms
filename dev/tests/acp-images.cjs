// Exercise the current demo without sending a deletion request or editing any image.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn, closeAccountPage } = require("./acp-session.cjs");
const engine = process.env.BROWSER || "chromium";

async function check(browser, width, lang, colorScheme, javaScriptEnabled) {
    const page = await browser.newPage({ viewport: { width, height: 900 }, colorScheme, javaScriptEnabled });
    page.setDefaultTimeout(6000);
    const find = selector => page.locator(selector);
    const capture = async name => {
        const current = new URL(page.url());
        assert.equal(current.origin, new URL(base).origin);
        assert.equal(current.pathname, "/admin/images.php");
        assert(await find(".fourcms-images-search").isVisible());
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        if (process.env.ACP_SCREENSHOTS) {
            await page.screenshot({ path: process.env.ACP_SCREENSHOTS + "/4cms-acp-images-" + engine + width + "-" + name + ".png" });
        }
    };
    try {
        await signIn(page, lang);
        const url = base + "images.php?action=modifyimages&l=" + lang;
        await page.goto(url);
        const row = find("[data-fourcms-select-row]").first();
        const submit = find(".fourcms-images-results button[type=submit]");
        const advanced = find(".fourcms-images-advanced");
        const order = find(".fourcms-images-order");
        assert(await row.isVisible());
        assert(await submit.isHidden());
        const more = find(".fourcms-images-more").first();
        const deletion = more.locator('a[href*="action=removeimage"]');
        assert(await deletion.isHidden());
        await capture("list");
        await more.locator("summary").press("Enter");
        assert(await deletion.isVisible());
        await capture("actions");
        await more.locator("summary").press("Enter");
        await find('[name=cat_id]').press("Tab");
        assert(await find('[name=include_children]').evaluate(el => el === document.activeElement));
        await find('[name=images_layout][value=list]').press("ArrowRight");
        assert(await find('[name=images_layout][value=grid]').isChecked());
        await row.focus();
        await row.evaluate(el => el.scrollIntoView({block:"center"}));
        await capture("grid");
        if (javaScriptEnabled) assert(await row.evaluate(el => {
            const rect = el.getBoundingClientRect();
            return document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2) === el;
        }));
        if (javaScriptEnabled) await row.click();
        else await row.press("Space");
        assert(await submit.isVisible() && await submit.isEnabled());
        await find('[name=images_layout][value=grid]').press("ArrowLeft");
        assert(await row.isChecked());
        await row.press("Space");
        assert(await submit.isHidden());
        if (javaScriptEnabled) {
            assert.match(await find("[data-fourcms-selected]").innerText(), /0$/);
        }
        const clear = find("[data-fourcms-clear-selection]");
        assert(await clear.isHidden());
        if (javaScriptEnabled) {
            const rows = find("[data-fourcms-select-row]");
            const all = find("[data-fourcms-select-all]");
            await row.click();
            await rows.nth(3).click({ modifiers: ["Shift"] });
            assert.equal(await find("[data-fourcms-select-row]:checked").count(), 4);
            assert(await all.evaluate(el => el.indeterminate));
            await find('[name=images_layout][value=list]').press("ArrowRight");
            assert.equal(await find("[data-fourcms-select-row]:checked").count(), 4);
            await capture("range-selection");
            await rows.nth(1).press("Shift+Space");
            assert.equal(await find("[data-fourcms-select-row]:checked").count(), 1);
            assert(await row.isChecked());
            await clear.press("Enter");
            assert.equal(await find("[data-fourcms-select-row]:checked").count(), 0);
            assert(await all.evaluate(el => document.activeElement === el && !el.indeterminate));
            assert(await clear.isHidden() && await submit.isHidden());
            await row.click();
            await page.goto(base + "categories.php?action=modifycats&l=" + lang);
            await page.goBack();
            await page.waitForFunction(() => {
                const form = document.querySelector(".fourcms-images-results");
                const checked = form?.querySelectorAll("[data-fourcms-select-row]:checked").length;
                return form?.querySelector("[data-fourcms-selected]").textContent.endsWith(" · " + checked)
                    && form.querySelector("[data-fourcms-clear-selection]").hidden === (checked === 0)
                    && form.querySelector('button[type="submit"]').disabled === (checked === 0);
            });
            if (await clear.isVisible()) await clear.press("Enter");
        }
        await order.locator("summary").press("Enter");
        await find('[name=limitnumber]').fill("1");
        await find(".fourcms-images-apply").press("Enter");
        assert.equal(await find("[data-fourcms-select-row]").count(), 1);
        assert.equal(await advanced.getAttribute("open"), null);
        assert.match(await order.locator("summary").innerText(), /1$/);
        await advanced.locator("summary").press("Enter");
        await find('[name=image_id]').fill("invalid");
        await find(".fourcms-images-apply").press("Enter");
        assert(await find('[name=image_id][aria-invalid=true]').isVisible());
        await capture("invalid");
        if (engine === "chromium" && javaScriptEnabled) {
            await page.emulateMedia({ forcedColors: "active" });
            await page.goto(url);
            const radio = find('[name=images_layout]:checked');
            assert(await radio.evaluate(el => getComputedStyle(el).opacity === "1" && el.offsetWidth >= 16));
        }
        console.log(engine, width, lang, javaScriptEnabled ? "enhanced" : "native", "passed");
    } finally {
        await page.setViewportSize({ width: 1440, height: 900 });
        await closeAccountPage(page);
    }
}

(async () => {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        await check(browser, 1440, "deutsch", "dark", true);
        await check(browser, 390, "english", "light", true);
        await check(browser, 320, "spanish", "dark", false);
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error.name, error.stack?.match(/acp-\w+\.cjs:\d+:\d+/g));
    process.exitCode = 1;
});
