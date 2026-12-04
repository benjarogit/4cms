// Use the populated local gallery and its existing test administrator.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn, closeAccountPage } = require("./acp-session.cjs");

const engine = process.env.BROWSER || "chromium";

async function checkPaginatedView(page) {
    const url = new URL(page.url());
    url.searchParams.set("from_album_size", "1");
    await page.goto(url.href);
    const album = page.locator(".fourcms-category-images");
    const grid = album.locator(".fourcms-gallery-grid");
    const list = album.locator(".fourcms-image-views [data-view=list]");
    await list.press("Enter");
    const lastPage = album.locator(".fourcms-category-pagination a:not([rel])").last();
    const lastNumber = new URL(await lastPage.getAttribute("href"), url).searchParams.get("page");
    const onLastPage = location => location.pathname.endsWith("/categories.php") && location.searchParams.get("page") === lastNumber;
    await Promise.all([page.waitForURL(onLastPage), lastPage.press("Enter")]);
    assert.equal(await album.locator(".fourcms-gallery-image-card").count(), 1);
    assert.equal(await list.getAttribute("aria-pressed", { timeout: 2000 }), "true");
    assert.equal(await grid.getAttribute("data-view"), "list");
    assert(await grid.evaluate(element =>
        element.firstElementChild.getBoundingClientRect().width >= element.clientWidth - 1));
    const badge = grid.locator(".fourcms-gallery-new");
    if (await badge.count()) {
        assert(await badge.isVisible());
        const colors = element => {
            const { backgroundColor, color } = getComputedStyle(element);
            return [backgroundColor, color];
        };
        assert.deepEqual(await badge.evaluate(colors), await list.evaluate(colors));
    }
    const detail = grid.locator(".fourcms-gallery-image-frame a");
    await Promise.all([page.waitForURL("**/details.php?*"), detail.press("Enter")]);
    const albumReturn = page.locator('.fourcms-gallery-trail a[href*="from_album_size=1"]');
    await Promise.all([page.waitForURL(onLastPage), albumReturn.press("Enter")]);
    assert.equal(await list.getAttribute("aria-pressed"), "true");

    await album.locator(".fourcms-image-views [data-view=grid]").press("Enter");
    assert.equal(await grid.getAttribute("data-view"), "grid");
    assert(await grid.evaluate(element => innerWidth < 480 ||
        element.firstElementChild.getBoundingClientRect().width < element.clientWidth * 0.6));
    await album.locator(".fourcms-image-views [data-view=full]").press("Enter");
    assert.equal(await grid.getAttribute("data-view"), "full");
    assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));

    const single = new URL(url);
    single.searchParams.set("cat_id", "1");
    await page.goto(single.href);
    assert.equal(await album.locator(".fourcms-gallery-image-card").count(), 1);
    assert.equal(await album.locator(".fourcms-category-pagination, .fourcms-image-views").count(), 0);
    assert.equal(await grid.getAttribute("data-view"), null);
}

async function check(browser, width, colorScheme) {
    const page = await browser.newPage({ viewport: { width, height: 900 }, colorScheme });
    page.setDefaultTimeout(7500);
    try {
        await signIn(page, "deutsch");
        await page.goto(new URL("/?l=deutsch", base).href);
        const album = page.getByRole("link", { name: "Form und Farbe", exact: true }).first();
        await page.goto(new URL(await album.getAttribute("href"), page.url()).href);
        const views = page.locator(".fourcms-category-images .fourcms-image-views");
        const cards = page.locator(".fourcms-category-images .fourcms-gallery-image-card");
        const card = cards.first();
        const title = card.locator("h3");
        const action = card.locator(".fourcms-gallery-image-actions button");
        assert.match(await action.getAttribute("aria-label"), / · /);
        assert((await action.getAttribute("aria-label")).endsWith(await title.innerText()));
        await views.locator("[data-view=list]").click();

        const longTitle = "Ein langer Titel für ein Album mit sehr vielen gebräuchlichen und zusammengesetzten Wörtern";
        await title.evaluate((heading, text) => { heading.textContent = text; }, longTitle);
        await cards.nth(1).locator("h3").evaluate(heading => { heading.textContent = "Lang".repeat(36); });
        await cards.nth(2).locator("h3").evaluate(heading => { heading.textContent = "Kurz"; });
        await card.locator(".fourcms-gallery-image-author").evaluate(author => { author.textContent = "Autor".repeat(26); });
        const commentIcon = card.locator(".fourcms-gallery-comment-icon");
        assert(await commentIcon.isVisible());
        assert.equal(await commentIcon.getAttribute("aria-hidden"), "true");
        assert.match(await card.locator(".fourcms-gallery-image-comments").ariaSnapshot(), /Kommentare:\s*\d+/);

        assert(await card.evaluate(element => {
            const title = element.querySelector(".fourcms-gallery-image-title").getBoundingClientRect();
            const meta = element.querySelector(".fourcms-gallery-image-meta").getBoundingClientRect();
            const action = element.querySelector(".fourcms-gallery-image-actions button").getBoundingClientRect();
            const bounds = node => node.getBoundingClientRect();
            const [author, comments] = element.querySelectorAll(".fourcms-gallery-image-meta p");
            return !!comments && action.width >= 44 && action.height >= 44
                && Math.abs(title.left - meta.left) < 1 && Math.abs(title.right - meta.right) < 1
                && meta.right < action.left && meta.top < action.bottom
                && Math.abs(bounds(author).top - bounds(comments).top) < 1
                && bounds(comments).right <= meta.right + 1 && comments.scrollWidth <= comments.clientWidth + 1;
        }));
        await action.focus();
        assert(await action.evaluate(button => button === document.activeElement));
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));

        await views.locator("[data-view=grid]").click();
        const heights = await cards.evaluateAll(entries => entries.map(entry => entry.getBoundingClientRect().height));
        assert(Math.max(...heights) - Math.min(...heights) < 1);
        assert.equal(await title.textContent(), longTitle);
        assert(await card.locator(".fourcms-lightbox-label").isVisible());
        await views.locator("[data-view=full]").click();
        assert.equal(await title.textContent(), longTitle);
        assert(await commentIcon.isHidden());
        assert(await card.locator(".fourcms-gallery-comment-label").isVisible());
        assert(await card.locator(".fourcms-lightbox-label").isVisible());
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        await checkPaginatedView(page);
        console.log(engine, width, colorScheme, "compact alignment, Lightbox labels, grid heights and album page view passed");
    } finally {
        await closeAccountPage(page);
    }
}

(async () => {
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        await check(browser, 320, "dark");
        await check(browser, 768, "light");
        await check(browser, 1440, "dark");
    } finally {
        await browser.close();
    }
})().catch(error => {
    console.error(error.name, error.stack?.match(/gallery-compact-album\.cjs:\d+:\d+/g));
    process.exitCode = 1;
});
