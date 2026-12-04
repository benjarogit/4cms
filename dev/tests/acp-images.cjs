// Exercise the current demo without sending a deletion request or editing any image.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn, closeAccountPage } = require("./acp-session.cjs");
const engine = process.env.BROWSER || "chromium";

async function check(browser, width, lang, colorScheme, javaScriptEnabled, hasTouch = false) {
    const page = await browser.newPage({ viewport: { width, height: 900 }, colorScheme, javaScriptEnabled, hasTouch });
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
        const published = find(".fourcms-images-result").filter({has: find(".fourcms-images-visible")}).first();
        const galleryUrl = new URL(await published.locator("h3 a").getAttribute("href"), url);
        await published.locator('.fourcms-images-row-actions a[href*="action=editimage"]').press("Enter");
        const galleryLink = find('.fourcms-image-edit a[target="_blank"][rel="noopener"]');
        assert.equal(new URL(await galleryLink.getAttribute("href"), page.url()).href, galleryUrl.href);
        const draft = find("#image-edit-image_name");
        await draft.fill("Unsaved browser fixture");
        const [gallery] = await Promise.all([page.waitForEvent("popup"), galleryLink.press("Enter")]);
        try {
            await gallery.waitForURL(galleryUrl.href);
            assert(await gallery.locator(".fourcms-gallery-detail").isVisible());
            assert(!await gallery.getByRole("heading", {name: "Unsaved browser fixture"}).count());
            assert.equal(await draft.inputValue(), "Unsaved browser fixture");
        } finally {
            await gallery.close();
            await page.goto(url);
        }
        if (!javaScriptEnabled) {
            const palette = () => page.evaluate(() => {
                const color = (selector, property) => getComputedStyle(document.querySelector(selector))[property];
                return {
                    mode: document.documentElement.dataset.bsTheme,
                    canvas: color(".fourcms-acp", "backgroundColor"),
                    status: color(".fourcms-images-visible", "backgroundColor"),
                    field: color(".fourcms-images-search .form-control", "backgroundColor"),
                    select: color(".fourcms-images-search .form-select", "backgroundColor"),
                    arrow: color(".fourcms-images-search .form-select", "backgroundImage"),
                };
            });
            const dark = await palette();
            assert.equal(dark.mode, undefined);
            assert.equal(dark.canvas, "rgb(21, 29, 39)");
            assert.equal(dark.status, "rgb(25, 60, 53)");
            assert.equal(dark.field, dark.canvas);
            assert.equal(dark.select, dark.canvas);
            await page.emulateMedia({ colorScheme: "light" });
            const light = await palette();
            assert.equal(light.mode, undefined);
            assert.equal(light.canvas, "rgb(242, 244, 246)");
            assert.equal(light.status, "rgb(224, 243, 233)");
            assert.notEqual(light.field, dark.field);
            assert.notEqual(light.select, dark.select);
            assert.notEqual(light.arrow, dark.arrow);
            await page.emulateMedia({ colorScheme: colorScheme });
        }
        const row = find("[data-fourcms-select-row]").first();
        const submit = find(".fourcms-images-results button[type=submit]");
        const advanced = find(".fourcms-images-advanced");
        const order = find(".fourcms-images-order");
        assert(await row.isVisible());
        assert(await submit.isHidden());
        const result = find(".fourcms-images-result").first();
        const actions = result.locator(".fourcms-images-row-actions");
        const scoreLabel = /^[0-5](?:\.\d+)? \/ 5$/;
        const rating = find(".fourcms-images-rating").filter({has: find("data").filter({hasText: scoreLabel})}).first();
        const checkRating = async () => {
            assert.match(await rating.locator("data").innerText(), scoreLabel);
            assert.match(await rating.locator("small").innerText(), /Stimmen|Votes|Votos/);
            assert(await rating.evaluate(el => el.scrollWidth <= el.clientWidth + 1));
            const unrated = find(".fourcms-images-rating").filter({hasNot: find("data")}).first();
            assert.match(await unrated.innerText(), /Noch keine Bewertungen|Not yet rated|Sin valoraciones/);
        };
        const edit = actions.locator('a[href*="action=editimage"]');
        const deletion = actions.locator('a[href*="action=removeimage"]');
        const files = result.locator(".fourcms-images-files");
        const checkEditorReturn = async layout => {
            const imageId = await row.getAttribute("value");
            await edit.press("Enter");
            await find(".fourcms-image-edit-actions a").press("Enter");
            await page.waitForURL(/#image-search-return$/);
            const returned = find("li#image-search-return");
            assert.equal(await returned.locator("[data-fourcms-select-row]").getAttribute("value"), imageId);
            assert(await returned.evaluate(el => el.matches(":target") && getComputedStyle(el).outlineWidth === "2px"));
            if (javaScriptEnabled) {
                await page.waitForFunction(() => {
                    const target = document.querySelector("#image-search-return").getBoundingClientRect();
                    const header = document.querySelector(".fourcms-acp-top").getBoundingClientRect();
                    return target.top >= Math.max(0, header.bottom) && target.top < innerHeight;
                });
            }
            await page.keyboard.press("Tab");
            assert(await row.evaluate(el => el === document.activeElement));
            if (layout === "grid") {
                assert(await find('[name=images_layout][value=grid]').isChecked());
            }
        };
        const opacity = () => actions.evaluate(el => getComputedStyle(el).opacity);
        assert.equal(await actions.locator("a svg[aria-hidden=true]").count(), 2);
        for (const action of [edit, deletion]) {
            assert(await action.getAttribute("aria-label"));
            const bounds = await action.boundingBox();
            assert(bounds.width >= 44 && bounds.height >= 44);
        }
        if (hasTouch) assert(await page.evaluate(() => matchMedia("(any-pointer: coarse)").matches));
        assert.equal(await opacity(), width > 760 && !hasTouch ? "0" : "1");
        await checkRating();
        await capture("list");
        if (javaScriptEnabled) await checkEditorReturn("list");
        await result.locator("h3").hover();
        assert.equal(await opacity(), "1");
        await page.mouse.move(0, 0);
        await deletion.focus();
        assert.equal(await opacity(), "1");
        assert.equal(await deletion.evaluate(el => document.activeElement === el), true);
        await files.locator("summary").press("Enter");
        assert(await files.locator("dl").isVisible());
        await capture("actions");
        await files.locator("summary").press("Enter");
        assert(await files.locator("dl").isHidden());
        await find('[name=cat_id]').press("Tab");
        assert(await find('[name=include_children]').evaluate(el => el === document.activeElement));
        await find('[name=images_layout][value=list]').press("ArrowRight");
        assert(await find('[name=images_layout][value=grid]').isChecked());
        await row.focus();
        await row.evaluate(el => el.scrollIntoView({block:"center"}));
        await capture("grid");
        await checkRating();
        if (javaScriptEnabled) await checkEditorReturn("grid");
        assert.equal(await opacity(), "1");
        assert(await result.evaluate(el => {
            const preview = el.querySelector(".fourcms-images-preview, .fourcms-images-no-preview").getBoundingClientRect();
            const checkbox = el.querySelector("[data-fourcms-select-row]").getBoundingClientRect();
            const edit = el.querySelector('.fourcms-images-row-actions a').getBoundingClientRect();
            return edit.top >= preview.top && edit.bottom <= preview.bottom && edit.right <= preview.right
                && edit.left >= checkbox.right;
        }));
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
        if (!javaScriptEnabled) {
            await page.goto(url);
            await checkEditorReturn("list");
        }
        if (engine === "chromium" && javaScriptEnabled) {
            await page.emulateMedia({ forcedColors: "active" });
            await page.goto(url);
            const radio = find('[name=images_layout]:checked');
            assert(await radio.evaluate(el => getComputedStyle(el).opacity === "1" && el.offsetWidth >= 16));
            assert.equal(await opacity(), "1");
            await page.emulateMedia({ forcedColors: "none" });
        }
        await page.goto(url);
        await edit.focus();
        await edit.press("Enter");
        const statistics = find(".fourcms-image-edit-counters");
        const summary = statistics.locator("summary");
        const checkbox = statistics.locator('[name="update_counters"]');
        const state = statistics.locator(".fourcms-image-edit-counters-state");
        const rawRating = statistics.locator('[name="image_rating"]');
        const visibility = find('[aria-labelledby="image-edit-visibility"]');
        await visibility.waitFor({ state: "visible" });
        assert(await visibility.locator('#image-edit-image_active').isVisible());
        assert(await visibility.locator('#image-edit-image_allow_comments').isVisible());
        assert(await rawRating.isHidden());
        assert(await state.isHidden());
        await summary.press("Enter");
        assert(await rawRating.isVisible() && await checkbox.isVisible());
        await checkbox.press("Space");
        assert(await checkbox.isChecked() && await state.isVisible());
        await summary.press("Enter");
        assert(await rawRating.isHidden() && await state.isVisible());
        assert.equal(await checkbox.evaluate(field => new FormData(field.form).get(field.name)), "1");
        await summary.press("Space");
        assert(await rawRating.isVisible() && await checkbox.isChecked());
        await checkbox.press("Space");
        assert(await state.isHidden());
        assert.equal(await checkbox.evaluate(field => new FormData(field.form).has(field.name)), false);
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        if (process.env.ACP_SCREENSHOTS) {
            await statistics.evaluate(element => element.scrollIntoView({block: "center", behavior: "instant"}));
            await page.screenshot({path: process.env.ACP_SCREENSHOTS + "/4cms-acp-statistics-" + engine + width + ".png"});
        }
        console.log(engine, width, lang, javaScriptEnabled ? "enhanced" : "native", hasTouch ? "touch emulation" : "pointer", "passed");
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
        if (engine === "chromium") await check(browser, 1024, "english", "light", true, true);
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error.name, error.stack?.match(/acp-\w+\.cjs:\d+:\d+/g));
    process.exitCode = 1;
});
