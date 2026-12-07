// Home page configuration: ACP fields, saved order and gallery rendering.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn } = require("./acp-session.cjs");

const gallery = new URL("../", base).href;

async function saveSettings(page, lang, spotlight, popular, latest, categories) {
    const query = "settings.php?action=modifysettings&section=appearance" + (lang === "english" ? "" : "&l=" + lang);
    await page.goto(base + query);
    await page.locator('input[name="setting_item[home_spotlight]"]').first().waitFor();
    await page.locator(`input[name="setting_item[home_spotlight]"][value="${spotlight}"]`).check();
    const fields = {home_popular_order: popular, home_latest_order: latest, home_categories_order: categories};
    for (const [name, value] of Object.entries(fields)) {
        await page.fill(`input[name="setting_item[${name}]"]`, String(value));
    }
    await Promise.all([
        page.waitForLoadState("load"),
        page.locator("form.fourcms-settings-form button[type=submit]").first().click(),
    ]);
    assert.equal(await page.locator(".alert-danger").count(), 0, `${lang}: settings save reported an error`);
}

async function galleryState(page, lang) {
    await page.goto(gallery + "index.php?l=" + lang);
    return page.evaluate(() => ({
        sections: [...document.querySelectorAll('section.fourcms-gallery-section h2')].map(h => h.id).filter(Boolean),
        spotlight: !!document.querySelector(".fourcms-gallery-random"),
        nav: [...document.querySelectorAll('nav.fourcms-gallery-discovery a[href^="#fourcms-gallery-"]')].map(a => a.getAttribute("href")),
        overflow: document.documentElement.scrollWidth - window.innerWidth,
    }));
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
                const settings = base + "settings.php?action=modifysettings&section=appearance" + (lang === "english" ? "" : "&l=" + lang);
                await page.goto(settings);
                const controls = page.locator("form.fourcms-settings-form");
                assert.equal(await controls.locator('input[name="setting_item[home_spotlight]"]').count(), 2,
                    `${tag}: slider control missing`);
                for (const name of ["home_popular_order", "home_latest_order", "home_categories_order"]) {
                    assert.equal(await controls.locator(`input[name="setting_item[${name}]"]`).count(), 1,
                        `${tag}: ${name} missing`);
                }
                const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                assert(overflow <= 1, `${tag}: settings overflow of ${overflow}px`);

                await saveSettings(page, lang, 0, 3, 1, 0);
                const custom = await galleryState(page, lang);
                assert.deepEqual(custom.sections, ["fourcms-gallery-latest", "fourcms-gallery-popular"],
                    `${tag}: custom order not rendered`);
                assert.equal(custom.spotlight, false, `${tag}: slider still visible`);
                assert.deepEqual(custom.nav.slice().sort(), ["#fourcms-gallery-latest", "#fourcms-gallery-popular"].sort(),
                    `${tag}: jump targets not adjusted`);
                assert(custom.overflow <= 1, `${tag}: gallery overflow of ${custom.overflow}px`);

                await saveSettings(page, lang, 1, 2, 3, 4);
                const defaults = await galleryState(page, lang);
                assert.deepEqual(defaults.sections,
                    ["fourcms-gallery-popular", "fourcms-gallery-latest", "fourcms-gallery-categories"],
                    `${tag}: default order not restored`);
                assert.equal(defaults.spotlight, true, `${tag}: slider not restored`);
            } finally {
                await context.close();
            }
        }
        console.log(`${engine} home page settings and gallery order passed`);
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(async error => {
    console.error(error.message);
    process.exitCode = 1;
});
