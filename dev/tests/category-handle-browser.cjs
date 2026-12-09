// Check the category drag source and accessible move path through the regular ACP.
// The test uses existing demo categories, never submits a move, and cancels all drafts.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn } = require("./acp-session.cjs");

async function categoryOrder(page) {
    return page.locator(".fourcms-category-tree > li").evaluateAll(items =>
        items.map(item => item.dataset.categoryId));
}

async function drag(page, source, target) {
    await source.scrollIntoViewIfNeeded();
    await target.scrollIntoViewIfNeeded();
    const from = await source.boundingBox();
    const to = await target.boundingBox();
    assert(from && to, "The category drag source or destination is not visible.");
    await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
    await page.mouse.down();
    await page.mouse.move(to.x + to.width / 2, to.y + to.height / 2, { steps: 8 });
    await page.mouse.up();
}

async function check(engine) {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        for (const [width, language] of [[320, "deutsch"], [1440, "english"]]) {
            const context = await browser.newContext({ viewport: { width, height: 900 } });
            const page = await context.newPage();
            page.setDefaultTimeout(12000);
            try {
                await signIn(page, language);
                await page.goto(base + "categories.php?action=modifycats");
                assert.equal(
                    await page.locator("main h1").innerText(),
                    (await page.locator("nav .fourcms-acp-link[aria-current=page]").textContent()).trim(),
                    "The category page title and active navigation label differ."
                );
                const row = page.locator('li[data-category-id="15"] > .fourcms-category-row');
                const name = row.locator(".fourcms-category-name");
                const handle = row.locator(".fourcms-sort-handle");
                const destination = page.locator('li[data-category-id="2"] > .fourcms-category-row');
                const initial = await categoryOrder(page);
                assert(initial.length > 0, "The category tree did not render.");
                assert.equal(await page.locator(".fourcms-category-actions input[name=move]").count(), 0,
                    "Redundant direct up/down actions remain in the row menu.");
                assert.equal(await page.locator(".fourcms-category-actions form[action*='ordercat']").count(), 0,
                    "The row menu still exposes a separate order form.");
                assert.equal(await row.locator(".fourcms-category-menu [data-move-category]").count(), 1,
                    "The explicit destination dialog is missing from the row menu.");
                assert.equal(await row.evaluate(element => element.draggable), false);
                assert.equal(await handle.evaluate(element => element.draggable), true);
                assert.equal(await row.evaluate(element => {
                    const children = [...element.children];
                    const content = element.getBoundingClientRect();
                    const rail = element.querySelector(".fourcms-category-leading");
                    const handle = element.querySelector(".fourcms-category-side .fourcms-sort-handle").getBoundingClientRect();
                    const info = element.querySelector(".fourcms-category-info").getBoundingClientRect();
                    const side = element.querySelector(".fourcms-category-side");
                    const menu = side.querySelector(".fourcms-category-menu").getBoundingClientRect();
                    return children.indexOf(rail)
                        < children.indexOf(element.querySelector(".fourcms-category-info"))
                        && children.indexOf(element.querySelector(".fourcms-category-info"))
                        < children.indexOf(side)
                        && side.contains(element.querySelector(".fourcms-sort-handle"))
                        && side.lastElementChild.classList.contains("fourcms-category-menu")
                        && content.left <= info.left && info.left < handle.left && handle.left < menu.left;
                }), true, "The disclosure, category information and trailing action rail are not ordered from left to right.");
                assert.equal(await row.evaluate(element => {
                    const x = selector => element.querySelector(selector).getBoundingClientRect().x;
                    return x(".fourcms-category-info") < x(".fourcms-sort-handle")
                        && x(".fourcms-sort-handle") < x(".fourcms-category-menu");
                }), true, "The category information, drag handle and row menu are not in the expected visual order.");
                assert.equal(await row.evaluate(element => {
                    const children = [...element.children];
                    const rail = element.querySelector(".fourcms-category-leading");
                    const side = element.querySelector(".fourcms-category-side");
                    return children.indexOf(rail) < children.indexOf(element.querySelector(".fourcms-category-info"))
                        && children.indexOf(element.querySelector(".fourcms-category-info")) < children.indexOf(side)
                        && side.contains(element.querySelector(".fourcms-sort-handle"));
                }), true, "The drag handle is not placed with the trailing row actions.");

                assert((await page.locator(".fourcms-category-switch input[role=switch]").count()) > 0,
                    "The quick visibility switch is missing from plain categories.");
                const switchState = await page.evaluate(() => {
                    return [...document.querySelectorAll(".fourcms-category-switch")].map(form => {
                        const input = form.querySelector("input[role=switch]");
                        const hidden = form.querySelector("input[name=visible]");
                        return {
                            named: Boolean((input.getAttribute("aria-label") || "").trim()),
                            labelled: Boolean(form.querySelector("label[for='" + input.id + "']")),
                            consistent: (input.checked ? "0" : "1") === hidden.value,
                            width: input.getBoundingClientRect().width,
                            height: input.getBoundingClientRect().height,
                            right: input.getBoundingClientRect().right,
                            viewport: window.innerWidth,
                        };
                    });
                });
                assert(switchState.every(item => item.named && item.labelled && item.consistent),
                    "A quick visibility switch lacks an accessible name, a label or a matching target value.");
                assert(switchState.every(item => item.width >= 24 && item.height >= 18 && item.right <= item.viewport),
                    "A quick visibility switch is too small or leaves the viewport.");
                assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), true,
                    "The category list overflows horizontally.");

                const controlOverlaps = await page.evaluate(() => {
                    const hit = (a, b) => a && b
                        && !(a.right <= b.left + 1 || b.right <= a.left + 1 || a.bottom <= b.top + 1 || b.bottom <= a.top + 1);
                    return [...document.querySelectorAll("li[data-category-id] > .fourcms-category-row")]
                        .flatMap(row => {
                            const id = row.parentElement.dataset.categoryId;
                            const toggle = row.querySelector(".fourcms-branch-toggle")?.getBoundingClientRect();
                            const handle = row.querySelector(".fourcms-sort-handle")?.getBoundingClientRect();
                            const info = row.querySelector(".fourcms-category-info")?.getBoundingClientRect();
                            const side = row.querySelector(".fourcms-category-side")?.getBoundingClientRect();
                            const quick = row.querySelector(".fourcms-category-switch")?.getBoundingClientRect();
                            const found = [];
                            if (hit(toggle, handle)) found.push(id + ":toggle/handle");
                            if (hit(handle, info)) found.push(id + ":handle/info");
                            if (hit(info, side)) found.push(id + ":info/side");
                            if (hit(quick, handle)) found.push(id + ":switch/handle");
                            if (hit(quick, info)) found.push(id + ":switch/info");
                            return found;
                        });
                });
                assert.deepEqual(controlOverlaps, [],
                    "Category row controls overlap: " + controlOverlaps.join(", "));

                await drag(page, name, destination);
                assert.equal(await page.locator("dialog[open]").count(), 0,
                    "Dragging the category name opened a move.");
                assert.deepEqual(await categoryOrder(page), initial,
                    "Dragging the category name changed the hierarchy.");

                await drag(page, handle, destination);
                const dialog = page.locator(".fourcms-sort-dialog");
                await dialog.waitFor({ state: "visible" });
                assert.match(await dialog.locator("h2").innerText(), /Küstenlicht \(#15\)/);
                assert.match(await dialog.locator("[data-move-preview]").innerText(), /Pflanzen und Glas \/ Küstenlicht/);
                assert.equal(await dialog.locator('[type="submit"]').isEnabled(), true);
                await page.keyboard.press("Escape");
                assert.equal(await page.locator("dialog[open]").count(), 0);
                assert.deepEqual(await categoryOrder(page), initial,
                    "Cancelling the destination preview changed the hierarchy.");

                const menu = row.locator(".fourcms-category-menu");
                await menu.locator("summary").focus();
                await page.keyboard.press("Enter");
                await menu.locator("[data-move-category]").focus();
                await page.keyboard.press("Enter");
                await dialog.waitFor({ state: "visible" });
                await page.keyboard.press("Escape");
                assert.deepEqual(await categoryOrder(page), initial,
                    "Cancelling the row-menu move changed the hierarchy.");
                console.log(`${engine} ${width}px ${language}: handle-only drag, move preview, keyboard menu and cancel passed`);
            } finally {
                await context.close();
            }
        }
    } finally {
        await browser.close();
    }
}

check(process.argv[2]).catch(error => {
    console.error(error.message);
    process.exitCode = 1;
});
