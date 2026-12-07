// I-33 box manager: create, order, disable and delete through the ACP.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn } = require("./acp-session.cjs");

const gallery = "http://4cms.localhost:8411/";

async function createBox(page, lang, {name, type, position, order, categories}) {
    const suffix = lang === "english" ? "" : "&l=" + lang;
    await page.goto(base + "homeboxes.php?action=add" + suffix);
    await page.fill('input[name="box_name"]', name);
    await page.selectOption('select[name="box_controller"]', type);
    await page.selectOption('select[name="box_position"]', String(position));
    await page.fill('input[name="box_order"]', String(order));
    if (categories.length) {
        await page.selectOption('select[name="box_categories[]"]', categories);
    }
    await Promise.all([
        page.waitForLoadState("load"),
        page.locator("form.card button[type=submit]").click(),
    ]);
    assert.equal(await page.locator("table tbody tr").count() > 0, true, `${name}: box missing in list`);
}

async function boxState(page, lang, name) {
    await page.goto(gallery + "index.php?l=" + lang);
    return page.evaluate(expected => {
        const heading = [...document.querySelectorAll("section.fourcms-gallery-section h2")]
            .find(h => h.textContent.trim() === expected);
        if (!heading) return {found: false};
        const section = heading.closest("section");
        const id = heading.id;
        return {
            found: true,
            id,
            order: [...document.querySelectorAll("section.fourcms-gallery-section h2")].map(h => h.id).indexOf(id),
            images: [...new Set([...section.querySelectorAll('a[href*="image_id="]')]
                .map(a => a.href.match(/image_id=(\d+)/)?.[1]))].sort(),
            nav: !!document.querySelector(`nav.fourcms-gallery-discovery a[href="#${id}"]`),
            slider: section.classList.contains("fourcms-gallery-slider"),
        };
    }, name);
}

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [width, lang] of [[320, "deutsch"], [1440, "english"]]) {
            const context = await browser.newContext({ viewport: { width, height: 900 } });
            const page = await context.newPage();
            page.setDefaultTimeout(12000);
            const tag = `${engine} ${width} ${lang}`;
            try {
                await signIn(page, lang);
                await createBox(page, lang, {
                    name: `Ausgewählt ${engine}`, type: "selected", position: 1, order: 5, categories: ["12", "13"],
                });
                const custom = await boxState(page, lang, `Ausgewählt ${engine}`);
                assert.equal(custom.found, true, `${tag}: box not rendered`);
                assert.equal(custom.order, 0, `${tag}: box is not first`);
                assert.deepEqual(custom.images, ["18", "19", "20"], `${tag}: wrong images`);
                assert.equal(custom.nav, true, `${tag}: jump target missing`);

                // Disable the box in the list.
                await page.goto(base + "homeboxes.php" + (lang === "english" ? "" : "?l=" + lang));
                const row = page.locator("table tbody tr", { hasText: `Ausgewählt ${engine}` }).first();
                await row.locator('input[role="switch"]').click();
                await page.waitForLoadState("load");
                const disabled = await boxState(page, lang, `Ausgewählt ${engine}`);
                assert.equal(disabled.found, false, `${tag}: disabled box still rendered`);

                // Delete it.
                await page.goto(base + "homeboxes.php" + (lang === "english" ? "" : "?l=" + lang));
                const row2 = page.locator("table tbody tr", { hasText: `Ausgewählt ${engine}` }).first();
                await row2.getByRole("link", { name: /Löschen|Delete/ }).click();
                await page.locator("form button.btn-danger").click();
                await page.waitForLoadState("load");
                assert.equal(await page.locator("table tbody tr", { hasText: `Ausgewählt ${engine}` }).count(), 0, `${tag}: box not deleted`);
            } finally {
                await context.close();
            }
        }
        console.log(`${engine} box manager create, order, disable and delete passed`);
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(error => { console.error(error.message); process.exitCode = 1; });
