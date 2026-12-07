// Exercises the development catalogue without submitting edits or uploads.
const assert = require("node:assert/strict");
const playwright = require("playwright-core");
const { base, signIn, closeAccountPage } = require("./acp-session.cjs");

const publicBase = new URL("../", base).href;

async function composer(page, label, nth = 0) {
    const source = page.locator("textarea[data-fourcms-keywords]").nth(nth);
    const editor = source.locator("xpath=following-sibling::*[1]");
    const entry = editor.locator("input.fourcms-keywords-entry");
    await entry.waitFor();
    assert(await source.isHidden());
    const labels = await entry.evaluate(input => Array.from(input.labels, item => item.textContent.trim().replace(/:$/, "")));
    assert.deepEqual(labels, [label]);
    return { source, editor, entry };
}

async function exercise({ source, editor, entry }) {
    const original = await source.inputValue();
    const tags = editor.locator(".fourcms-keywords-tag");
    const before = await tags.count();
    const removes = editor.locator(".fourcms-keywords-remove");
    const status = entry.page().locator(".fourcms-keywords-snackbar");
    assert.equal(await removes.count(), before);
    assert.equal(await editor.getByRole("button").count(), before * 2);
    assert(await entry.evaluate(input => input.parentElement.classList.contains("fourcms-keywords-field")));
    if (before > 0) {
        assert.match(await removes.first().getAttribute("aria-label"), /entfernen|quitar|remove/i);
    }
    const touch = await entry.evaluate(() => matchMedia("(pointer: coarse)").matches);
    const activate = async tag => touch ? tag.tap() : tag.click();
    await source.evaluate(el => {
        el.form.dataset.submissions = "0";
        el.form.addEventListener("submit", event => {
            event.preventDefault();
            el.form.dataset.submissions = String(Number(el.form.dataset.submissions) + 1);
        });
    });
    await entry.fill("Blaue Stunde QA");
    await entry.press("Enter");
    assert.equal(await source.evaluate(el => el.form.dataset.submissions), "0");
    assert.equal(await tags.count(), before + 1);
    assert((await status.textContent()).includes("Blaue Stunde QA"));
    assert((await source.inputValue()).split(",").includes("Blaue Stunde QA"));
    await entry.pressSequentially("Nacht am Meer QA,");
    assert((await source.inputValue()).split(",").includes("Nacht am Meer QA"));

    await entry.evaluate(input => {
        const data = new DataTransfer();
        data.setData("text/plain", "Licht QA, Schatten QA\r\n0");
        const paste = new Event("paste", { bubbles: true, cancelable: true });
        Object.defineProperty(paste, "clipboardData", { value: data });
        input.dispatchEvent(paste);
    });
    assert((await source.inputValue()).endsWith("Licht QA,Schatten QA,0"));
    assert((await status.textContent()).includes("3"));
    await entry.fill("Noch ohne Enter QA");
    assert((await source.inputValue()).endsWith("0,Noch ohne Enter QA"));
    const edit = editor.getByRole("button", { name: /Blaue Stunde QA$/ });
    assert(await edit.evaluate(button => {
        const bounds = button.getBoundingClientRect();
        const minimum = matchMedia("(pointer: coarse)").matches ? 44 : 24;
        return bounds.width >= minimum && bounds.height >= minimum;
    }));
    await activate(edit);
    assert(await entry.evaluate(el => el === document.activeElement && el.selectionStart === 0 && el.selectionEnd === el.value.length));
    assert.equal(await entry.inputValue(), "Blaue Stunde QA");
    await entry.fill("Nacht am Meer QA");
    await entry.press("Enter");
    assert((await source.inputValue()).split(",").includes("Blaue Stunde QA"));
    await activate(edit);
    await entry.fill("Morgendämmerung QA");
    await entry.press("Enter");
    assert((await source.inputValue()).split(",").includes("Morgendämmerung QA"));
    assert(!(await source.inputValue()).includes("Blaue Stunde QA"));
    assert((await status.textContent()).includes("Morgendämmerung QA"));

    const renamed = editor.getByRole("button", { name: /Morgendämmerung QA$/ });
    await activate(renamed);
    await entry.pressSequentially(",");
    assert((await source.inputValue()).includes("Morgendämmerung QA"));
    await entry.press("Escape");
    await activate(renamed);
    await entry.press("Backspace");
    assert((await source.evaluate(el => new FormData(el.form).get(el.name))).includes("Morgendämmerung QA"));
    await activate(editor.getByRole("button", { name: /Nacht am Meer QA$/ }));
    await entry.press("Escape");
    assert((await source.inputValue()).includes("Morgendämmerung QA"));
    await activate(renamed);
    await entry.press("Backspace");
    await entry.press("Enter");
    assert(!(await source.inputValue()).includes("Morgendämmerung QA"));
    assert((await status.textContent()).includes("Morgendämmerung QA"));

    await entry.press("ArrowLeft");
    assert(await tags.last().evaluate(button => button === document.activeElement));
    await tags.last().press("Delete");
    assert(!(await source.inputValue()).includes("Noch ohne Enter QA"));
    assert(await entry.evaluate(el => el === document.activeElement));
    await entry.fill("Zum Entfernen QA");
    await entry.press("Enter");
    const removeIndex = (await tags.allTextContents()).indexOf("Zum Entfernen QA");
    assert(removeIndex >= 0, "The removal fixture tag was not added.");
    await activate(tags.nth(removeIndex));
    assert.equal(await editor.locator(".fourcms-keywords-tag.is-editing").count(), 1,
        "Starting an edit removed the chip from the visible list.");
    await entry.press("Escape");
    await removes.nth(removeIndex).click();
    assert(!(await source.inputValue()).includes("Zum Entfernen QA"),
        "The remove control did not drop the tag from the submitted value.");
    assert((await status.textContent()).includes("Zum Entfernen QA"));
    const categoryWord = await entry.evaluate(input => {
        const select = input.form.querySelector('select[name="cat_id"]');
        const text = select?.selectedOptions?.[0]?.textContent ?? "";
        return (text.match(/[\p{L}]{4,}/u) || [null])[0];
    });
    if (categoryWord) {
        await entry.fill(categoryWord.slice(0, 2));
        const options = entry.page().locator(".fourcms-keywords-suggestions [role=option]");
        await entry.page().waitForTimeout(700);
        const words = await options.allTextContents();
        assert(words.some(word => word.toLowerCase() === categoryWord.toLowerCase()),
            `A word from the category was not suggested: ${categoryWord} in ${words.join(", ")}`);
        await entry.fill("");
    }
    await entry.fill("L".repeat(220));
    await entry.press("Enter");
    assert(await editor.evaluate(el => el.scrollWidth <= el.clientWidth));
    await source.evaluate(el => el.form.reset());
    await entry.page().waitForFunction(({ id, count }) => {
        const input = document.getElementById(id);
        return input.value === "" && input.closest(".fourcms-keywords").querySelectorAll(".fourcms-keywords-tag").length === count;
    }, { id: await entry.getAttribute("id"), count: before });
    assert.equal(await source.inputValue(), original);
    assert.equal(await tags.count(), before);
    assert.equal(await status.textContent(), "");
}

(async () => {
    const engine = process.env.BROWSER || "chromium";
    const browser = await playwright[engine].launch({ executablePath: process.env.BROWSER_BIN });
    try {
        const scenarios = [
            [320, "deutsch", "dark", "Tags", "Tags enthalten", "Nur Tags"],
            [918, "english", "light", "Tags", "Tags contain", "Tags only"],
            [1440, "spanish", "dark", "Etiquetas", "Las etiquetas contienen", "Solo etiquetas"],
        ];
        for (const [width, language, colorScheme, label, filterLabel, searchOption] of scenarios) {
            const page = await browser.newPage({ viewport: { width, height: 900 }, colorScheme, hasTouch: width === 320 });
            page.setDefaultTimeout(5000);
            try {
                await signIn(page, language);
                await page.goto(base + "images.php?action=editimage&image_id=13&l=" + language);
                await exercise(await composer(page, label));
                await page.goto(base + "images.php?action=addimages&num_newimages=2&l=" + language);
                const one = await composer(page, label);
                assert.equal(await page.locator("textarea[data-fourcms-keywords]").count(), 2);
                await one.entry.fill("Nur erstes Bild QA");
                await one.entry.press("Enter");
                assert.equal(await page.locator("textarea[data-fourcms-keywords]").nth(1).inputValue(), "");
                await page.goto(base + "validateimages.php?action=validateimages&l=" + language);
                const pending = page.locator('a[href*="validateimages.php?action=editimage"]').first();
                assert(await pending.count(), "The pending-media demo needs at least one entry.");
                await page.goto(new URL(await pending.getAttribute("href"), base).href);
                await exercise(await composer(page, label));

                await page.goto(base + "images.php?action=modifyimages&l=" + language);
                assert.equal(await page.getByLabel(filterLabel, { exact: true }).count(), 1);

                await page.goto(publicBase + "member.php?action=uploadform&l=" + language);
                await exercise(await composer(page, label));
                await page.goto(publicBase + "member.php?action=editimage&image_id=13&l=" + language);
                await exercise(await composer(page, label));
                await page.goto(publicBase + "search.php?l=" + language);
                assert.equal(await page.locator('select[name="search_fields"] option[value="image_keywords"]').textContent(), searchOption);
                await page.goto(base + "home.php");
                console.log(engine, width, language, "published, batch, pending, upload and contributor inputs passed");
            } finally { await closeAccountPage(page); }
        }
        const page = await browser.newPage({ viewport: { width: 320, height: 900 }, javaScriptEnabled: false });
        try {
            await signIn(page, "deutsch");
            await page.goto(publicBase + "member.php?action=uploadform&l=deutsch");
            const textarea = page.locator('textarea[name="image_keywords"]');
            assert(await textarea.isVisible());
            await textarea.fill("Blaue Stunde, Wasser");
            assert.equal(await textarea.inputValue(), "Blaue Stunde, Wasser");
            assert.equal(await page.locator(".fourcms-keywords").count(), 0);
            await page.goto(base + "home.php");
            console.log(engine, "comma-separated fallback passed");
        } finally { await closeAccountPage(page); }
        const legacy = await browser.newPage();
        try {
            const raw = " blue hour ,  film , 0 ";
            await legacy.setContent('<form><label for="legacy">Keywords</label><textarea id="legacy" name="image_keywords" data-fourcms-keywords>'
                + raw + '</textarea></form>');
            await legacy.addScriptTag({ url: new URL("templates/fourcms-keywords.js", publicBase).href });
            const { source, entry } = await composer(legacy, "Keywords");
            await entry.fill("film");
            assert.equal(await source.evaluate(el => new FormData(el.form).get("image_keywords")), raw);
            await entry.press("Enter");
            assert.equal(await source.inputValue(), raw);
            await entry.evaluate(input => {
                input.value = "夜景,";
                input.dispatchEvent(new InputEvent("input", { bubbles: true, isComposing: true }));
            });
            assert.equal(await source.inputValue(), raw);
            await legacy.getByRole("button", { name: /blue hour$/ }).evaluate(button => button.click());
            assert.equal(await source.inputValue(), raw);
            await entry.evaluate(input => input.dispatchEvent(new CompositionEvent("compositionend", { bubbles: true })));
            assert.equal(await source.inputValue(), "blue hour,film,0,夜景");
            await entry.fill("星空");
            await entry.press("Enter");
            assert.equal(await source.inputValue(), "blue hour,film,0,夜景,星空");
            await entry.fill("Water");
            await entry.evaluate(input => {
                input.value = "Provisional";
                input.dispatchEvent(new InputEvent("input", { bubbles: true, isComposing: true }));
            });
            await legacy.getByRole("button", { name: /星空$/ }).evaluate(button => button.click());
            assert.equal(await source.inputValue(), "blue hour,film,0,夜景,星空,Water");
            await entry.evaluate(input => {
                input.value = "水辺";
                input.dispatchEvent(new CompositionEvent("compositionend", { bubbles: true }));
            });
            await entry.press("Enter");
            assert.equal(await source.inputValue(), "blue hour,film,0,夜景,星空,水辺");
            console.log(engine, "legacy serialization with duplicate draft passed");
        } finally { await legacy.close(); }
    } finally { await browser.close(); }
})().catch(error => {
    console.error(error.name, error.stack?.match(/keyword-input\.cjs:\d+:\d+/g));
    process.exitCode = 1;
});
