// I-33 box: ACP category multi-select, visibility and gallery placement.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn } = require("./acp-session.cjs");

const gallery = new URL("../", base).href;

async function save(page, lang, {title, categories, order}) {
    const suffix = lang === "english" ? "" : "&l=" + lang;
    await page.goto(base + "settings.php?action=modifysettings&section=appearance" + suffix);
    await page.locator('select[name="setting_item[home_box_categories][]"]').waitFor();
    const values = {
        "setting_item[home_spotlight]": "1", "setting_item[home_popular_order]": "2",
        "setting_item[home_latest_order]": "3", "setting_item[home_categories_order]": "4",
        "setting_item[home_box_title]": title, "setting_item[home_box_order]": String(order),
    };
    for (const [name, value] of Object.entries(values)) {
        const field = page.locator(`input[name="${name}"]`);
        if (await field.count()) await field.fill(value).catch(() => page.locator(`input[name="${name}"][value="${value}"]`).check());
    }
    await page.locator('select[name="setting_item[home_box_categories][]"]').selectOption(categories);
    if (categories.length) {
        assert.equal(await page.locator(".fourcms-settings-unsaved").isVisible(), true,
            `${lang}: multi-select change is not marked as unsaved`);
    }
    await Promise.all([
        page.waitForLoadState("load"),
        page.locator("form.fourcms-settings-form button[type=submit]").first().click(),
    ]);
    assert.equal(await page.locator(".alert-danger").count(), 0, `${lang}: save error`);
}

async function galleryState(page, lang) {
    await page.goto(gallery + "index.php?l=" + lang);
    return page.evaluate(() => {
        const box = document.querySelector('section[aria-labelledby="fourcms-gallery-box"]');
        return {
            order: [...document.querySelectorAll("section.fourcms-gallery-section h2")].map(h => h.id),
            boxIds: box ? [...new Set([...box.querySelectorAll('a[href*="image_id="]')].map(a => a.href.match(/image_id=(\d+)/)?.[1]))].sort() : [],
            boxTitle: box?.querySelector("h2")?.textContent.trim() ?? "",
            boxAuthor: box?.querySelector(".fourcms-gallery-image-author")?.textContent.trim() ?? "",
            boxPicture: !!box?.querySelector("picture source[type='image/webp']"),
            navBox: !!document.querySelector('nav.fourcms-gallery-discovery a[href="#fourcms-gallery-box"]'),
        };
    });
}

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [width, lang] of [[320, "deutsch"], [1440, "english"]]) {
            const context = await browser.newContext({ viewport: { width, height: 900 } });
            const page = await context.newPage();
            page.setDefaultTimeout(10000);
            const tag = `${engine} ${width} ${lang}`;
            try {
                await signIn(page, lang);
                const suffix = lang === "english" ? "" : "&l=" + lang;
                await page.goto(base + "settings.php?action=modifysettings&section=appearance" + suffix);
                const select = page.locator('select[name="setting_item[home_box_categories][]"]');
                assert.equal(await select.count(), 1, `${tag}: category select missing`);
                assert.equal(await select.getAttribute("multiple"), "", `${tag}: select is not multiple`);
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                assert(overflow <= 1, `${tag}: settings overflow of ${overflow}px`);

                await save(page, lang, {title: "Ausgewählt", categories: ["12", "13"], order: 1});
                const custom = await galleryState(page, lang);
                assert.equal(custom.order[0], "fourcms-gallery-box", `${tag}: box is not first`);
                assert.deepEqual(custom.boxIds, ["18", "19", "20"], `${tag}: box shows the wrong images`);
                assert.equal(custom.boxTitle, "Ausgewählt", `${tag}: box title missing`);
                assert.equal(custom.boxAuthor, "baselineqa", `${tag}: box author missing`);
                assert.equal(custom.boxPicture, true, `${tag}: box cards miss the WebP picture`);
                assert.equal(custom.navBox, true, `${tag}: box jump target missing`);

                await save(page, lang, {title: "", categories: [], order: 1});
                const empty = await galleryState(page, lang);
                assert.equal(empty.order.includes("fourcms-gallery-box"), false, `${tag}: empty box still rendered`);
                assert.equal(empty.navBox, false, `${tag}: empty box keeps its jump target`);

                await save(page, lang, {title: "", categories: [], order: 0});
            } finally {
                await context.close();
            }
        }
        console.log(`${engine} I-33 box selection, visibility and placement passed`);
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(error => { console.error(error.message); process.exitCode = 1; });
