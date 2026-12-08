// Run with Node on the local, populated demo. Chromium uses a disposable guest profile.
import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { once } from "node:events";
import { mkdtemp, readFile, rm } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { setTimeout as wait } from "node:timers/promises";

const profile = await mkdtemp(join(tmpdir(), "fourcms-navigation-"));
const browser = spawn("chromium", [
    "--headless", "--disable-background-networking", "--remote-debugging-pipe",
    "--user-data-dir=" + profile, "about:blank",
], { stdio: ["ignore", "ignore", "ignore", "pipe", "pipe"] });
const closed = once(browser, "close");
const pending = new Map();
let sequence = 0;
let buffer = "";
browser.stdio[4].setEncoding("utf8").on("data", chunk => {
    const messages = (buffer + chunk).split("\0");
    buffer = messages.pop();
    for (const message of messages) {
        const reply = JSON.parse(message);
        pending.get(reply.id)?.(reply);
    }
});

function send(method, params = {}, sessionId) {
    return new Promise((resolve, reject) => {
        const id = ++sequence;
        const timer = setTimeout(() => reject(new Error("Chromium timed out on " + method)), 10000);
        pending.set(id, reply => {
            clearTimeout(timer);
            pending.delete(id);
            if (reply.error) reject(new Error(reply.error.message));
            else resolve(reply.result);
        });
        browser.stdio[3].write(JSON.stringify({ id, method, params, sessionId }) + "\0");
    });
}

try {
    const { targetId } = await send("Target.createTarget", { url: "about:blank" });
    const { sessionId } = await send("Target.attachToTarget", { targetId, flatten: true });
    const page = (method, params) => send(method, params, sessionId);
    async function evaluate(expression) {
        const reply = await page("Runtime.evaluate", { expression, returnByValue: true });
        if (reply.exceptionDetails) throw new Error(reply.exceptionDetails.exception?.description);
        return reply.result.value;
    }
    async function expect(expression) {
        for (let attempt = 0; attempt < 60; attempt++) {
            if (await evaluate(expression)) return;
            await wait(50);
        }
        assert.fail(expression);
    }
    async function escape() {
        for (const type of ["keyDown", "keyUp"]) {
            await page("Input.dispatchKeyEvent", { type, key: "Escape", code: "Escape", windowsVirtualKeyCode: 27 });
        }
    }
    await page("Page.navigate", { url: "http://4cms.localhost:8411/?l=deutsch" });
    await expect("document.querySelector('.fourcms-gallery-nav[data-enhanced]')");
    await evaluate(`
        const menu = document.querySelector('.fourcms-gallery-nav');
        const toggle = menu.querySelector('summary');
        const albums = menu.querySelector('.fourcms-gallery-category-nav');
        const category = albums.querySelector('summary');
        const search = document.querySelector('.fourcms-gallery-header-search > summary');
        const headerSearch = document.querySelector('.fourcms-gallery-header-search');
        const keywords = headerSearch.querySelector('input[type=search]');
        const suggest = value => {
            keywords.value = value;
            keywords.dispatchEvent(new Event('input', { bubbles: true }));
        };
        const links = menu.querySelector('nav');
        const tree = albums.querySelector('.fourcms-gallery-category-tree');
        const filter = albums.querySelector('.fourcms-album-filter');
        const query = filter.querySelector('input');
        const matches = filter.querySelector('ul');
        const findAlbum = value => {
            query.focus();
            query.value = value;
            query.dispatchEvent(new Event('input', { bubbles: true }));
        };
        const parentAlbum = [...tree.querySelectorAll('a')].find(a => a.textContent === 'Stadt und Wege');
        const outerBranch = parentAlbum.nextElementSibling;
        const innerBranch = outerBranch.querySelector('details');
        const originalRows = [...tree.children];
        const bounds = node => node.getBoundingClientRect();
    `);
    await expect("!document.querySelector('form[name=jumpbox]') && document.querySelector('#fourcms-home-page-size button')?.textContent === 'Für Listen übernehmen'");
    await expect("document.querySelector('#fourcms-home-page-size button')?.textContent === 'Für Listen übernehmen'");
    await evaluate(`
        const feature = document.querySelector('.fourcms-feature-stage');
        const controls = document.querySelector('.fourcms-feature-controls');
        const choices = [...controls.querySelectorAll('.fourcms-feature-picker button')];
        const activeSlide = () => feature.querySelector('.fourcms-gallery-spotlight:not([inert])');
        const selected = index => choices[index].getAttribute('aria-selected') === 'true'
            && choices.filter(b => b.getAttribute('aria-selected') === 'true').length === 1
            && feature.querySelectorAll('.fourcms-gallery-spotlight:not([inert])').length === 1
            && choices.every((button, position) => button.tabIndex === (position === index ? 0 : -1))
            && choices[index].getAttribute('aria-controls') === activeSlide().id
            && activeSlide().getAttribute('aria-labelledby') === choices[index].id
            && activeSlide().getAttribute('role') === 'tabpanel'
            && activeSlide() === feature.children[index]
            && controls.querySelector('[role=status]').textContent.includes(activeSlide().querySelector('h3').textContent)
            && activeSlide().querySelector('.fourcms-feature-view').href === activeSlide().querySelector('h3 a').href;
    `);
    await expect("choices.length === 6 && selected(0) && !controls.hidden && choices[0].matches('[role=tablist] > [role=tab]')");
    await expect("[...feature.children].every(slide => slide.querySelector('canvas[aria-hidden=true]'))");
    await expect("choices.every(button => button.querySelector('canvas[aria-hidden=true]') && button.title)");
    await evaluate(`
        const play = controls.querySelector('.fourcms-feature-play');
        const clock = controls.querySelector('.fourcms-feature-time span').getAnimations()[0];
        const touch = (type, x, y) => {
            const point = new Touch({identifier: 1, target: feature, clientX: x, clientY: y});
            return feature.dispatchEvent(new TouchEvent(type, {
                bubbles: true, cancelable: true, changedTouches: [point],
                touches: type === 'touchstart' ? [point] : []
            }));
        };
    `);
    await expect("clock.playState === 'running' && play.title === 'Diashow anhalten'");
    // Replacing the button text during pointer entry loses the tap in Firefox.
    await expect(`(() => {
        const target = play.firstChild;
        play.dispatchEvent(new PointerEvent('pointerenter', { pointerType: 'touch' }));
        touch('touchstart', 180, 80);
        return play.firstChild === target && clock.playState === 'paused';
    })()`);
    await evaluate("touch('touchcancel', 180, 80)");
    await expect("clock.playState === 'running'");
    await evaluate("clock.finish()");
    await expect("selected(1) && clock.playState === 'running'");
    await evaluate("activeSlide().querySelector('h3 a').focus()");
    await expect("clock.playState === 'paused' && play.title === 'Diashow starten'");
    await evaluate("touch('touchstart', 180, 80)");
    await expect("touch('touchend', 100, 180) && selected(1)");
    await evaluate("touch('touchstart', 180, 80)");
    await expect("!touch('touchend', 60, 85) && selected(2) && document.activeElement === choices[2]");
    await evaluate("play.click()");
    await expect("clock.playState === 'running'");
    await page("Emulation.setEmulatedMedia", { features: [{name: "prefers-reduced-motion", value: "reduce"}] });
    await expect("clock.playState === 'paused'");
    await page("Emulation.setEmulatedMedia", { features: [] });
    await evaluate("choices[0].click()");
    console.log("Rotation, touch cancellation, vertical scroll, swipe focus and reduced motion passed");
    await evaluate("choices[0].focus()");
    for (const [key, index] of [["ArrowLeft", 5], ["ArrowRight", 0], ["End", 5], ["Home", 0]]) {
        await page("Input.dispatchKeyEvent", { type: "keyDown", key, code: key });
        await page("Input.dispatchKeyEvent", { type: "keyUp", key, code: key });
        await expect("selected(" + index + ") && document.activeElement === choices[" + index + "]");
    }
    await evaluate("feature.closest('section').dir = 'rtl'");
    for (const type of ["keyDown", "keyUp"]) {
        await page("Input.dispatchKeyEvent", { type, key: "ArrowLeft", code: "ArrowLeft" });
    }
    await expect("selected(1) && document.activeElement === choices[1]");
    await evaluate("touch('touchstart', 70, 80)");
    await expect("!touch('touchend', 180, 85) && selected(2)");
    await expect("new DOMMatrix(getComputedStyle(controls.querySelector('button[data-step=\"1\"] svg')).transform).a === -1");
    await evaluate("feature.closest('section').removeAttribute('dir'); choices[0].click()");
    await page("Emulation.setDeviceMetricsOverride", { width: 918, height: 900, deviceScaleFactor: 1, mobile: false });
    for (const features of [[], [{ name: "forced-colors", value: "active" }]]) {
        await page("Emulation.setEmulatedMedia", { features });
        await evaluate("play.focus()");
        for (const target of [
            "choices[0]",
            "controls.querySelector('button[data-step=\"-1\"]')",
            "controls.querySelector('button[data-step=\"1\"]')",
            "activeSlide().querySelector('a')",
        ]) {
            for (const type of ["keyDown", "keyUp"]) {
                await page("Input.dispatchKeyEvent", { type, key: "Tab", code: "Tab", windowsVirtualKeyCode: 9 });
            }
            await expect("document.activeElement === " + target);
        }
        await expect(`selected(0) && document.activeElement === activeSlide().querySelector('a')
            && document.activeElement.matches(':focus-visible') && !choices[0].matches(':focus-visible')
            && getComputedStyle(choices[0], '::after').content === '""'
            && getComputedStyle(choices[1], '::after').content === 'none'`);
    }
    await page("Emulation.setEmulatedMedia", { features: [] });
    for (const width of [320, 512, 768, 918, 1440]) {
        await page("Emulation.setDeviceMetricsOverride", { width, height: 900, deviceScaleFactor: 1, mobile: false });
        await expect(`(() => {
            const buttons = [...controls.querySelectorAll('button')];
            controls.scrollIntoView({block: 'center'});
            const top = bounds(controls).top;
            for (const step of controls.querySelectorAll('button[data-step], .fourcms-feature-play')) {
                const icon = step.querySelector('svg[aria-hidden="true"][focusable="false"]');
                if (!icon || !step.getAttribute('aria-label') || step.textContent.trim()) return false;
                const glyph = bounds(icon);
                const target = bounds(step);
                if (Math.abs(glyph.left + glyph.width / 2 - target.left - target.width / 2) > 1
                    || Math.abs(glyph.top + glyph.height / 2 - target.top - target.height / 2) > 1) return false;
            }
            for (const choice of choices) {
                const canvas = choice.querySelector('canvas');
                const visible = getComputedStyle(canvas).display !== 'none';
                if (visible !== (innerWidth >= 768)) return false;
                if (visible) {
                    const image = bounds(canvas);
                    const button = bounds(choice);
                    if (image.left < button.left || image.top < button.top || image.right > button.right
                        || image.bottom > button.bottom || getComputedStyle(choice, '::before').content !== 'none') return false;
                }
            }
            for (const [index, choice] of choices.entries()) {
                choice.click();
                if (!selected(index) || bounds(controls).top !== top) return false;
                const slide = activeSlide();
                const badge = slide.querySelector('.fourcms-gallery-new');
                const rating = slide.querySelector('.fourcms-gallery-preview-rating');
                if (badge) {
                    if (rating && bounds(badge).right > bounds(rating).left) return false;
                    const group = badge.parentElement;
                    if (rating) rating.remove();
                    const label = document.createRange();
                    label.selectNodeContents(badge);
                    const singleLine = label.getClientRects().length === 1;
                    if (rating) group.append(rating);
                    if (!singleLine) return false;
                }
            }
            controls.querySelector('[data-step="1"]').click();
            if (!selected(0)) return false;
            controls.querySelector('[data-step="-1"]').click();
            if (!selected(5)) return false;
            choices[0].click();
            if (innerWidth >= 768) {
                const active = getComputedStyle(choices[0]);
                const inactive = getComputedStyle(choices[1]);
                if (active.backgroundColor === inactive.backgroundColor || active.borderColor !== inactive.borderColor
                    || getComputedStyle(choices[0], '::after').content !== '""'
                    || getComputedStyle(choices[1], '::after').content !== 'none') return false;
            }
            return document.documentElement.scrollWidth <= innerWidth && buttons.every(button => {
                const box = bounds(button);
                return box.width >= 24 && box.height >= 24
                    && document.elementFromPoint(box.left + box.width / 2, box.top + box.height / 2) === button;
            });
        })()`);
        await expect(`(() => {
            const grids = [...document.querySelectorAll('.fourcms-gallery-home .fourcms-gallery-grid')];
            const switches = [...document.querySelectorAll('.fourcms-image-views')];
            const shelfLabels = [...document.querySelectorAll('.fourcms-shelf-label')];
            if (shelfLabels.length !== 2 || shelfLabels.some(label => bounds(label).width <= 12
                || getComputedStyle(label).clipPath !== 'none')) return false;
            if (grids.length !== 2 || switches.length !== 2) return false;
            const stage = document.querySelector('.fourcms-feature-stage');
            const featureBadges = [...stage.querySelectorAll('.fourcms-gallery-new, .fourcms-gallery-preview-rating')];
            if (!featureBadges.some(badge => badge.matches('.fourcms-gallery-new'))
                || !featureBadges.some(badge => badge.matches('.fourcms-gallery-preview-rating'))
                || featureBadges.some(badge => {
                    const group = badge.parentElement;
                    const media = group.parentElement;
                    return !group.matches('.fourcms-gallery-spotlight-badges')
                        || !media.matches('.fourcms-gallery-spotlight-media')
                        || getComputedStyle(group).pointerEvents !== 'none'
                        || getComputedStyle(media).maskImage !== 'none';
                })) return false;
            const samples = grids.flatMap(grid => {
                const cards = grid.querySelectorAll('.fourcms-gallery-image-card');
                return [...cards[0].querySelectorAll('h3, .fourcms-gallery-image-album, .fourcms-gallery-image-author'),
                    cards[1].querySelector('h3')];
            });
            const originals = samples.map(node => node.textContent);
            samples.forEach((node, index) => {
                // Change only text nodes in this disposable page to exercise
                // pathological lengths without storing synthetic catalogue data.
                const label = node.querySelector('a') ?? node;
                label.firstChild.data = index % 4 === 3 ? 'Kurz' :
                    ('Zwischen Licht und Schatten – ' + 'UngetrennterName'.repeat(8)).repeat(3);
            });
            for (const view of ['grid', 'list', 'full', 'grid']) {
                const button = switches[1].querySelector('[data-view="' + view + '"]');
                button.scrollIntoView({block:'center'});
                const before = bounds(button).top;
                button.click();
                if (Math.abs(bounds(button).top - before) > 2) return false;
                if (!switches.every(group => group.querySelector('[aria-pressed=true]').dataset.view === view)) return false;
                for (const grid of grids) {
                    const image = grid.querySelector('.fourcms-gallery-image-frame img');
                    const author = grid.querySelector('.fourcms-gallery-image-author');
                    if (getComputedStyle(image).objectFit !== (view === 'grid' ? 'cover' : 'contain')) return false;
                    if (Boolean(bounds(author).width) !== (view !== 'grid')) return false;
                    if (view === 'full' && innerWidth === 1440) {
                        const frame = bounds(image.closest('.fourcms-gallery-image-frame'));
                        const caption = bounds(image.closest('.fourcms-gallery-image-card').querySelector('.fourcms-gallery-image-caption'));
                        if (caption.left < frame.right || caption.top >= frame.bottom) return false;
                    }
                    for (const rating of grid.querySelectorAll('.fourcms-gallery-thumbnail-badges > .fourcms-gallery-preview-rating')) {
                        const score = bounds(rating);
                        const frame = bounds(rating.closest('.fourcms-gallery-image-frame'));
                        const badge = rating.parentElement.querySelector('.fourcms-gallery-new');
                        if (score.left < frame.left || score.right > frame.right || score.top < frame.top || score.bottom > frame.bottom
                            || getComputedStyle(rating).pointerEvents !== 'none') return false;
                        if (badge) {
                            const fresh = bounds(badge);
                            if (score.left < fresh.right && score.right > fresh.left
                                && score.top < fresh.bottom && score.bottom > fresh.top) return false;
                        }
                    }
                    if (view === 'list') {
                        const columns = innerWidth >= 992 ? 2 : 1;
                        if (bounds(grid.children[columns]).top <= bounds(grid.firstElementChild).top) return false;
                        if (columns === 2 && bounds(grid.children[1]).top !== bounds(grid.firstElementChild).top) return false;
                    }
                    if (view === 'grid' && bounds(grid.children[1]).top !== bounds(grid.firstElementChild).top) return false;
                    if (view === 'grid') {
                        const cards = [...grid.querySelectorAll('.fourcms-gallery-image-card')];
                        if (cards.some(card => Math.abs(bounds(card).height - bounds(cards[0]).height) > 1)) return false;
                        if (cards.some(card => Math.abs(bounds(card.querySelector('h3')).height
                            - bounds(cards[0].querySelector('h3')).height) > 1)) return false;
                    }
                    if (view === 'grid' && innerWidth === 1440 && bounds(grid.lastElementChild).top !== bounds(grid.firstElementChild).top) return false;
                }
            }
            samples.forEach((node, index) => (node.querySelector('a') ?? node).firstChild.data = originals[index]);
            return document.documentElement.scrollWidth <= innerWidth;
        })()`);
        console.log("Feature choices, wrapping and hit targets passed at", width);
    }
    await page("Emulation.setDeviceMetricsOverride", { width: 320, height: 900, deviceScaleFactor: 1, mobile: false });
    await page("Page.setFontSizes", { fontSizes: { standard: 24 } });
    try {
        await expect(`(() => {
            const grid = document.querySelector('.fourcms-gallery-home .fourcms-gallery-grid');
            const views = document.querySelector('.fourcms-image-views');
            const fresh = grid.querySelector('.fourcms-gallery-thumbnail-badges > .fourcms-gallery-new');
            const overlay = fresh?.parentElement;
            if (!overlay || getComputedStyle(document.documentElement).fontSize !== '24px') return false;
            const existing = overlay.querySelector('.fourcms-gallery-preview-rating');
            const rating = existing ?? document.querySelector('.fourcms-feature-stage .fourcms-gallery-preview-rating').cloneNode(true);
            if (!existing) overlay.append(rating);
            try {
                for (const view of ['grid', 'list', 'full']) {
                    views.querySelector('[data-view="' + view + '"]').click();
                    const frame = bounds(overlay.closest('.fourcms-gallery-image-frame'));
                    const a = bounds(fresh);
                    const b = bounds(rating);
                    if ([a, b].some(badge => badge.width <= 0 || badge.height <= 0 || badge.left < frame.left
                        || badge.right > frame.right || badge.top < frame.top || badge.bottom > frame.bottom)) return false;
                    if (a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top) return false;
                    if (view === 'full') {
                        const caption = overlay.closest('.fourcms-gallery-image-card').querySelector('.fourcms-gallery-image-caption');
                        if (bounds(caption).top < frame.bottom) return false;
                    }
                }
                return document.documentElement.scrollWidth <= innerWidth;
            } finally {
                if (!existing) rating.remove();
                views.querySelector('[data-view="grid"]').click();
            }
        })()`);
    } finally {
        await page("Page.setFontSizes", { fontSizes: { standard: 16 } });
    }
    await page("Page.setFontSizes", { fontSizes: { standard: 32 } });
    try {
        await expect("getComputedStyle(document.documentElement).fontSize === '32px'");
        await expect("document.documentElement.scrollWidth <= innerWidth && bounds(controls).height < 220");
        await expect("bounds(choices[0]).top === bounds(choices[5]).top");
        await expect("bounds(document.querySelector('.fourcms-gallery-discovery a')).height < 200");
    } finally {
        await page("Page.setFontSizes", { fontSizes: { standard: 16 } });
    }
    await evaluate("scrollTo(0, 0)");
    for (const width of [320, 390, 959, 960, 1440]) {
        await page("Emulation.setDeviceMetricsOverride", { width, height: 600, deviceScaleFactor: 1, mobile: false });
        await expect("menu.open === (innerWidth >= 960)");
        await evaluate("search.focus(); search.click()");
        await expect("headerSearch.open && document.activeElement === keywords");
        await evaluate("suggest('Gewebe')");
        await expect(`headerSearch.querySelector('.fourcms-header-image-results li a')?.textContent.includes('Gewebe aus Licht und Schatten')
            && headerSearch.querySelector('.fourcms-header-image-results img')?.naturalWidth > 0
            && headerSearch.querySelector('button[type=submit]').textContent === 'Alle Ergebnisse'`);
        await evaluate("suggest('KÜSTENLICHT stadt')");
        await expect(`headerSearch.querySelector('li small')?.textContent === 'Stadt und Wege › Fernwege'
            && bounds(headerSearch.querySelector('.fourcms-header-search-panel')).right <= innerWidth`);
        await evaluate("suggest('Interne Auswahl')");
        await expect("!headerSearch.querySelector('li') && headerSearch.querySelector('form a').href.includes('search.php')");
        await escape();
        await expect("!headerSearch.open && document.activeElement === search");
        await evaluate("search.click()");
        await expect("keywords.value === 'Interne Auswahl' && document.activeElement === keywords");
        await evaluate("suggest(''); search.focus(); search.click()");
        await expect("!headerSearch.open && document.activeElement === search");
        await evaluate("if (!menu.open) toggle.click(); category.click()");
        await expect("albums.open && !filter.hidden");
        await expect(`!outerBranch.open && bounds(parentAlbum).width > 0
            && bounds(parentAlbum).right <= bounds(outerBranch.firstElementChild).left
            && bounds(outerBranch.firstElementChild).width >= 44
            && outerBranch.firstElementChild.textContent === 'Unteralben von Stadt und Wege'`);
        for (const branch of ["outerBranch", "innerBranch"]) {
            await evaluate(branch + ".firstElementChild.focus()");
            for (const type of ["keyDown", "keyUp"]) {
                await page("Input.dispatchKeyEvent", { type, key: "Enter", code: "Enter", windowsVirtualKeyCode: 13, text: type === "keyDown" ? "\r" : "" });
            }
            await expect(branch + ".open");
        }
        await evaluate("innerBranch.querySelector('a').focus()");
        await escape();
        await expect("!innerBranch.open && outerBranch.open && document.activeElement === innerBranch.firstElementChild");
        await escape();
        await expect("!outerBranch.open && albums.open && document.activeElement === outerBranch.firstElementChild");
        await evaluate("findAlbum('KÜSTENLICHT stadt')");
        await expect(`matches.childElementCount === 1 && !bounds(tree).width
            && matches.querySelector('small').textContent === 'Stadt und Wege › Fernwege'
            && matches.querySelector('a').href === [...innerBranch.querySelectorAll('a')].find(a => a.textContent === 'Küstenlicht').href`);
        await page("Input.dispatchKeyEvent", { type: "keyDown", key: "Enter", code: "Enter", windowsVirtualKeyCode: 13 });
        await page("Input.dispatchKeyEvent", { type: "keyUp", key: "Enter", code: "Enter", windowsVirtualKeyCode: 13 });
        await expect("document.activeElement === matches.querySelector('a')");
        await escape();
        await expect("albums.open && document.activeElement === query && !query.value && bounds(tree).width > 0");
        await evaluate("findAlbum('Interne Auswahl')");
        await expect("matches.hidden && filter.querySelector('[role=status]').textContent === 'Keine passende Kategorie gefunden.'");
        await evaluate("findAlbum('bogen')");
        await expect("matches.querySelector('small')?.textContent === 'Architektur'");
        await evaluate("filter.querySelector('button').click(); category.click(); if (innerWidth < 960) toggle.click()");
        if (width < 960) {
            await expect("Math.abs(bounds(toggle).top - bounds(search).top) < 2");
            await evaluate("toggle.click(); category.focus(); category.click()");
            await expect("albums.open && bounds(links).bottom <= innerHeight");
            await escape();
            await expect("menu.open && !albums.open && document.activeElement === category");
            await escape();
            await expect("!menu.open && document.activeElement === toggle");
            await evaluate("toggle.click(); search.focus()");
            await expect("!menu.open");
            await evaluate("toggle.click(); document.querySelector('main').click()");
            await expect("!menu.open");
        } else {
            await evaluate("category.click()");
            await expect("albums.open");
            await expect(`tree.children.length > 0 && (tree.children.length >= 7
                ? getComputedStyle(tree).gridTemplateColumns.split(' ').length === 2
                : getComputedStyle(tree).gridTemplateColumns === 'none')`);
            await expect("!tree.textContent.includes('Interne Auswahl')");
            // Exercise both sides of the threshold without changing the demo database.
            await evaluate("tree.replaceChildren(...Array.from({length: 6}, () => document.createElement('li')))");
            await expect("getComputedStyle(tree).gridTemplateColumns === 'none'");
            await evaluate("tree.append(document.createElement('li'))");
            await expect("getComputedStyle(tree).gridTemplateColumns.split(' ').length === 2");
            await expect("bounds(tree).left >= 0 && bounds(tree).right <= innerWidth");
            await evaluate("tree.replaceChildren(...originalRows); category.click()");
        }
        await expect("document.documentElement.scrollWidth <= innerWidth");
        await expect(`(() => {
            return !document.querySelector('.fourcms-footer-directory')
                && document.querySelector('.fourcms-footer-credits')
                && tree.children.length === originalRows.length
                && [...tree.querySelectorAll('a')].some(a => a.textContent.trim() === 'Stadt und Wege');
        })()`);
        await evaluate("document.querySelector('.fourcms-footer-top').click()");
        await expect("document.activeElement.id === 'fourcms-gallery-start'");
        console.log("Navigation passed at", width);
    }
    await evaluate("category.focus()");
    await page("Emulation.setDeviceMetricsOverride", { width: 959, height: 600, deviceScaleFactor: 1, mobile: false });
    await expect("!menu.open && document.activeElement === toggle");
    await page("Emulation.setDeviceMetricsOverride", { width: 960, height: 600, deviceScaleFactor: 1, mobile: false });
    await expect("menu.open && document.activeElement === category");
    console.log("Focus preserved across the mobile breakpoint");

    // Follow the public link so this test also works with different local category IDs.
    const album = await evaluate("[...tree.querySelectorAll('a')].find(a => a.textContent.trim() === 'Form und Farbe' || a.getAttribute('aria-label') === 'Form und Farbe · Album öffnen')?.href");
    assert.ok(album, "Import the expanded local demo before running this test.");
    const leaf = await evaluate("[...tree.querySelectorAll('a')].find(a => a.textContent.trim() === 'Touren in Vorbereitung')?.href");
    assert.ok(leaf);
    const parent = await evaluate("[...tree.querySelectorAll('a')].find(a => a.textContent.trim() === 'Fernwege')?.href");
    const shortCategory = await evaluate("parentAlbum.href");
    assert.ok(parent && shortCategory);
    await page("Page.navigate", { url: leaf });
    await expect(`(() => {
        const empty = document.querySelector('.fourcms-category-images .fourcms-gallery-message');
        return document.querySelector('main h1')?.textContent.trim() === 'Touren in Vorbereitung'
            && empty?.textContent.trim() === 'In dieser Kategorie sind keine Bilder vorhanden.'
            && !document.querySelector('.fourcms-category-spotlight')
            && !document.querySelector('.fourcms-gallery-browse-form')
            && !document.querySelector('.fourcms-footer-directory')
            && document.querySelector('.fourcms-footer-credits');
    })()`);
    await page("Page.navigate", { url: parent });
    await expect(`(() => {
        const empty = document.querySelector('.fourcms-category-images .fourcms-gallery-message');
        const children = [...document.querySelectorAll('.fourcms-category-children .fourcms-gallery-category-heading h3 a')];
        return document.querySelector('main h1')?.textContent.trim() === 'Fernwege'
            && empty?.textContent.trim() === 'Diesem Album sind keine Bilder direkt zugeordnet.'
            && children.some(a => a.textContent.trim() === 'Küstenlicht')
            && !empty.textContent.includes('Öffne eines davon')
            && !document.querySelector('.fourcms-category-spotlight')
            && !document.querySelector('.fourcms-gallery-browse-form')
            && !document.querySelector('.fourcms-footer-directory');
    })()`);
    await evaluate("[...document.querySelectorAll('.fourcms-category-children .fourcms-gallery-category-heading h3 a')].find(a => a.textContent.trim() === 'Küstenlicht').click()");
    await expect("document.querySelector('main h1')?.textContent.trim() === 'Küstenlicht'");
    await page("Page.navigate", { url: shortCategory });
    await expect(`(() => {
        const counts = [...document.querySelectorAll('.fourcms-gallery-category-count')];
        return document.querySelector('main h1')?.textContent.trim() === 'Stadt und Wege'
            && !document.querySelector('.fourcms-category-sections')
            && counts.some(node => node.textContent.includes('inkl. Unteralben'))
            && !document.querySelector('.fourcms-gallery-browse-form')
            && !document.querySelector('.fourcms-footer-directory');
    })()`);
    await page("Page.navigate", { url: album });
    await expect(`(() => {
        const links = document.querySelector('.fourcms-category-sections');
        return links && links.querySelectorAll('a').length === 2;
    })()`);
    const catalogue = JSON.parse(await readFile(new URL("../demo-gallery/catalog.json", import.meta.url), "utf8"));
    const expected = catalogue.find(item => item.name === "Form und Farbe").images;
    const cards = ".fourcms-category-images .fourcms-gallery-image-frame";
    const images = "Array.from(document.querySelectorAll('" + cards + " img'))";
    let discussionUrl;
    for (const width of [320, 768, 1440]) {
        await page("Emulation.setDeviceMetricsOverride", { width, height: 850, deviceScaleFactor: 1, mobile: false });
        await page("Page.navigate", { url: album });
        await expect(images + ".length === 9 && " + images + ".every(img => img.complete && img.naturalWidth > 0)");
        await expect("document.documentElement.scrollWidth <= innerWidth && document.querySelector('main').scrollWidth <= document.querySelector('main').clientWidth");
        await evaluate("document.querySelector('.fourcms-image-views [data-view=grid]').click()");
        await expect(images + ".every(img => getComputedStyle(img).objectFit === 'cover')");
        await expect("getComputedStyle(document.querySelector('.fourcms-category-images .fourcms-gallery-grid')).gridTemplateColumns.split(' ').length >= 2");
        await evaluate("document.querySelector('.fourcms-image-views [data-view=full]').click()");
        await expect(images + ".every(img => getComputedStyle(img).objectFit === 'contain')");
        const entries = images + ".map(img => [new URL(img.src).pathname.split('/').pop(), img.alt])";
        const firstPage = await evaluate(entries);
        if (process.argv.includes("--discussion")) {
            discussionUrl = await evaluate(images + ".find(img => img.src.endsWith('/weave.jpg'))?.closest('a').href");
            assert.ok(discussionUrl, "Expected weave.jpg on the first demo album page.");
        }
        await evaluate("document.querySelector('.fourcms-category-pagination [rel=next]').click()");
        await expect("document.querySelector('.fourcms-category-pagination [aria-current]')?.textContent === '2'");
        await expect(images + ".length === 1 && " + images + "[0].naturalWidth > 0");
        await expect("document.querySelector('.fourcms-image-views [data-view=full]')?.getAttribute('aria-pressed') === 'true' && getComputedStyle(" + images + "[0]).objectFit === 'contain'");
        const bothPages = firstPage.concat(await evaluate(entries));
        assert.equal(bothPages.length, Object.keys(expected).length);
        assert.deepEqual(Object.fromEntries(bothPages), expected);
        // Verify the actual second-page return destination without casting a demo vote.
        await evaluate(images + "[0].closest('a').click()");
        await expect(`(() => {
            const title = document.querySelector('.fourcms-detail-title');
            const average = title?.querySelector('.fourcms-detail-average');
            const rating = title?.querySelector('#fourcms-gallery-rating');
            return Boolean(title?.querySelector('h1') && average?.textContent.trim()
                && rating?.querySelector('.fourcms-gallery-vote'));
        })()`);
        await expect(`(() => {
            const nav = document.querySelector('.fourcms-detail-adjacent');
            const neighbor = nav?.querySelector('a');
            return nav?.querySelectorAll('a').length === 1
                && getComputedStyle(nav, '::before').content === 'none'
                && getComputedStyle(neighbor, '::before').content === 'none'
                && neighbor.getBoundingClientRect().width >= nav.getBoundingClientRect().width * .90;
        })()`);
        await expect(`(() => {
            const form = document.querySelector('.fourcms-gallery-vote');
            const choices = [...form.querySelectorAll('input[type=radio]')];
            return !form.checkValidity() && choices.length === 5 && choices.every((choice, index) =>
                choice.value === String(index + 1) && choice.labels.length && choice.required &&
                choice.getBoundingClientRect().width >= 44 && choice.getBoundingClientRect().height >= 44);
        })()`);
        await evaluate("document.querySelector('.fourcms-score-options input').focus()");
        for (const type of ["keyDown", "keyUp"]) {
            await page("Input.dispatchKeyEvent", { type, key: "ArrowRight", code: "ArrowRight", windowsVirtualKeyCode: 39 });
        }
        await expect("new FormData(document.querySelector('.fourcms-gallery-vote')).get('rating') === '2'");
        await evaluate("[...document.querySelectorAll('.fourcms-gallery-trail a')].at(-1).click()");
        await expect("document.querySelector('.fourcms-category-pagination [aria-current]')?.textContent === '2'");
        await expect("document.querySelector('.fourcms-image-views [data-view=full]')?.getAttribute('aria-pressed') === 'true'");
        await evaluate("document.querySelector('.fourcms-category-pagination [rel=prev]').click()");
        await expect("document.querySelector('.fourcms-category-pagination [aria-current]')?.textContent === '1'");
        await expect("document.querySelector('.fourcms-image-views [data-view=full]')?.getAttribute('aria-pressed') === 'true'");
        console.log("Ten distinct album previews across two pages at", width);

        // Open an interior image and follow its next link back through the previous preview.
        await expect(images + ".length === 9");
        await evaluate(images + "[4].closest('a').click()");
        const nav = "document.querySelector('.fourcms-detail-adjacent')";
        await expect(nav + "?.querySelectorAll('a img').length === 2");
        await expect(`(() => {
            const nav = ${nav};
            const divider = getComputedStyle(innerWidth > 576 ? nav : nav.querySelector('[rel=next]'), '::before');
            const directions = Array.from(nav.querySelectorAll('.fourcms-detail-neighbor-direction'),
                node => node.getBoundingClientRect().top);
            return divider.content === '""' && divider.pointerEvents === 'none'
                && (innerWidth > 576 ? divider.borderInlineStartWidth : divider.borderBlockStartWidth) === '1px'
                && directions.length === 2
                && (innerWidth > 576 ? directions[0] === directions[1] : directions[0] < directions[1]);
        })()`);
        await evaluate(nav + ".scrollIntoView({block:'center'})");
        await expect("[..." + nav + ".querySelectorAll('img')].every(i => i.alt === '' && i.naturalWidth > 0)");
        await expect("document.documentElement.scrollWidth <= innerWidth");
        const neighbors = await evaluate("[..." + nav + ".querySelectorAll('a')].map(link => ["
            + "decodeURIComponent(new URL(link.querySelector('img').src).pathname.split('/').pop()),"
            + "link.querySelector('strong').textContent])");
        assert.equal(neighbors.length, 2);
        assert.notEqual(neighbors[0][0], neighbors[1][0]);
        for (const [file, label] of neighbors) assert.equal(expected[file], label);
        const title = await evaluate("document.querySelector('h1').textContent");
        const next = nav + ".querySelector('[rel=next]')";
        const nextTitle = await evaluate(next + ".querySelector('strong').textContent");
        await evaluate(next + ".click()");
        await expect("document.querySelector('h1')?.textContent === " + JSON.stringify(nextTitle));
        await expect("location.hash === '#fourcms-detail-title' && document.activeElement.id === 'fourcms-detail-title'");
        await expect(nav + "?.querySelector('[rel=prev] strong')?.textContent === " + JSON.stringify(title));
        await evaluate(nav + ".querySelector('[rel=prev]').click()");
        await expect("document.querySelector('h1')?.textContent === " + JSON.stringify(title));
        await expect("location.hash === '#fourcms-detail-title' && document.activeElement.id === 'fourcms-detail-title'");
        if (width <= 576) {
            await expect(`(() => {
                const neighbors = ${nav};
                const rect = node => node.getBoundingClientRect();
                const previews = [...neighbors.querySelectorAll('.fourcms-detail-neighbor-preview')].map(rect);
                const captions = [...neighbors.querySelectorAll('.fourcms-detail-neighbor-caption')].map(rect);
                return previews[0].left === previews[1].left && captions[0].left === captions[1].left
                    && previews[1].right <= captions[1].left;
            })()`);
        }
        console.log("Adjacent previews, title focus and return navigation passed at", width);
    }
    // Imported descriptions may contain wide preformatted text or fixed-width tables.
    await page("Emulation.setDeviceMetricsOverride", { width: 320, height: 850, deviceScaleFactor: 1, mobile: false });
    await expect(`(() => {
        const description = document.createElement('section');
        description.className = 'fourcms-detail-description';
        const content = document.createElement('div');
        const pre = document.createElement('pre');
        pre.textContent = 'W'.repeat(160);
        const table = document.createElement('table');
        table.style.width = '900px';
        table.insertRow().insertCell().textContent = 'Imported data';
        content.append(pre, table);
        description.append(content);
        document.querySelector('.fourcms-detail-information').prepend(description);
        const fits = content.scrollWidth > content.clientWidth && getComputedStyle(content).overflowX === 'auto'
            && document.documentElement.scrollWidth <= innerWidth;
        description.remove();
        return fits;
    })()`);
    console.log("Wide detail descriptions stay within the mobile page");
    // Remove optional blocks only in this disposable page. A lone related
    // preview should use the available width on both sides of the breakpoint.
    await evaluate(`document.querySelectorAll('#comments, .fourcms-detail-discussion-link, .fourcms-detail-actions')
        .forEach(element => element.remove())`);
    for (const width of [927, 928]) {
        await page("Emulation.setDeviceMetricsOverride", { width, height: 850, deviceScaleFactor: 1, mobile: false });
        await expect(`(() => {
            const rect = selector => document.querySelector(selector).getBoundingClientRect();
            const title = rect('.fourcms-detail-title');
            const viewer = rect('.fourcms-detail-viewer');
            const info = rect('.fourcms-detail-information');
            const preview = rect('.fourcms-gallery-related-preview');
            const layout = rect('.fourcms-detail-layout');
            if (preview.top < Math.max(info.bottom, viewer.bottom) || document.documentElement.scrollWidth > innerWidth) return false;
            return innerWidth < 928
                ? title.bottom <= viewer.top && viewer.bottom <= info.top
                : title.left >= viewer.right && title.top === viewer.top && info.top >= title.bottom
                    && Math.abs(preview.width - layout.width) < 1;
        })()`);
    }
    console.log("Detail layout without comments or actions passed at 927 and 928");
    if (discussionUrl) {
        await page("Page.navigate", { url: discussionUrl });
        const posts = "Array.from(document.querySelectorAll('#comments .fourcms-comment'))";
        await expect(posts + ".length === 2");
        await expect("document.querySelector('#fourcms-detail-comments span').textContent === '2'");
        await expect("document.querySelector('.fourcms-detail-discussion-link .fourcms-detail-comment-count')?.textContent.trim() === '2'");
        await evaluate("document.querySelector('.fourcms-detail-discussion-link').click()");
        await expect("location.hash === '#comments' && document.activeElement === document.getElementById('comments')");
        await evaluate("globalThis.detailLocation = location.pathname + location.search");
        await evaluate("document.querySelector('.fourcms-discussion-return').click()");
        await expect(`location.hash === '#fourcms-detail-title'
            && location.pathname + location.search === detailLocation
            && document.activeElement === document.querySelector('.fourcms-detail-title h1')`);
        await evaluate("document.querySelector('.fourcms-detail-discussion-link').click()");
        await expect("location.hash === '#comments' && document.activeElement === document.getElementById('comments')");
        await expect(posts + ".every(p => p.querySelector('time[datetime]') && p.querySelector('.fourcms-comment-date').hash === '#' + p.id)");
        await evaluate(posts + "[1].querySelector('.fourcms-comment-date').click()");
        await expect("document.querySelector(':target') === " + posts + "[1]");
        for (const width of [320, 390, 768, 1440]) {
            await page("Emulation.setDeviceMetricsOverride", { width, height: 850, deviceScaleFactor: 1, mobile: false });
            await page("Emulation.setEmulatedMedia", { features: [{ name: "prefers-color-scheme", value: width < 500 ? "light" : "dark" }] });
            await evaluate("document.querySelector('#comments').scrollIntoView()");
            await expect("document.documentElement.scrollWidth <= innerWidth");
            await expect(`(() => {
                const viewer = document.querySelector('.fourcms-detail-viewer').getBoundingClientRect();
                const facts = document.querySelector('.fourcms-detail-information').getBoundingClientRect();
                const discussion = document.querySelector('#comments').getBoundingClientRect();
                const image = document.querySelector('.fourcms-detail-media img');
                const preview = document.querySelector('.fourcms-gallery-related-preview .fourcms-gallery-spotlight');
                if (preview) {
                    const media = preview.querySelector('.fourcms-gallery-spotlight-media');
                    const caption = preview.querySelector('.fourcms-gallery-spotlight-caption');
                    const m = media.getBoundingClientRect();
                    const c = caption.getBoundingClientRect();
                    if (c.top < m.top || c.bottom > m.bottom || c.left < m.left || c.right > m.right
                        || caption.querySelector('h3 a').href !== media.querySelector('a').href) return false;
                    const slot = media.querySelector('a');
                    const original = [...slot.childNodes];
                    const fallback = document.createElement('span');
                    fallback.className = 'fourcms-media-placeholder';
                    const symbol = document.createElement('span');
                    symbol.className = 'fourcms-media-symbol';
                    fallback.append(symbol);
                    slot.replaceChildren(fallback);
                    try {
                        if (symbol.getBoundingClientRect().bottom >= c.top) return false;
                    } finally {
                        slot.replaceChildren(...original);
                    }
                }
                const title = document.querySelector('.fourcms-detail-title').getBoundingClientRect();
                return (innerWidth >= 928 ? facts.left >= viewer.right && title.left === facts.left
                    && title.top === viewer.top && facts.top >= title.bottom
                    : viewer.top >= title.bottom && facts.top >= viewer.bottom) && discussion.top >= Math.max(viewer.bottom, facts.bottom)
                    && getComputedStyle(image).objectFit === 'contain';
            })()`);
            // Imported descriptions can contain tables wider than the information column.
            await expect(`(() => {
                const row = document.createElement('div');
                row.className = 'fourcms-detail-description';
                row.innerHTML = '<div><table style="min-width:1600px"><tbody><tr><td>Wide</td></tr></tbody></table></div>';
                document.querySelector('.fourcms-detail-facts').before(row);
                try {
                    const value = row.querySelector('div');
                    value.scrollLeft = 50;
                    return value.scrollLeft > 0 && document.documentElement.scrollWidth <= innerWidth;
                } finally {
                    row.remove();
                }
            })()`);
            // Stress unbroken guest names, subjects and text without changing stored comments.
            await evaluate("for (const e of document.querySelectorAll('.fourcms-comment-guest strong, .fourcms-comment h3, .fourcms-comment-body')) e.append('x'.repeat(200))");
            await expect(posts + ".every(p => p.scrollWidth <= p.clientWidth && p.querySelector('.fourcms-comment-body').scrollWidth <= p.querySelector('.fourcms-comment-body').clientWidth)");
            await evaluate("for (const e of document.querySelectorAll('.fourcms-comment-guest strong, .fourcms-comment h3, .fourcms-comment-body')) e.lastChild.remove()");
            console.log("Discussion layout and long text passed at", width);
        }
    }
    if (process.argv.includes("--playback")) {
        await page("Page.navigate", { url: "http://4cms.localhost:8411/?l=deutsch" });
        const album = "[...document.links].find(a => a.textContent.trim() === 'Klang und Bewegung')?.href";
        await expect(album);
        await page("Page.navigate", { url: await evaluate(album) });
        const samples = [["tone.wav", 0, 0], ["wide.mov", 640, 360], ["tall.mov", 360, 640]];
        const links = [];
        for (const [file] of samples) {
            const poster = file.split(".")[0];
            const link = `document.querySelector('.fourcms-category-images img[src*="fourcms-playback-${poster}.jpg"]')?.closest('a')?.href`;
            await expect(link);
            links.push(await evaluate(link));
        }
        for (const [index, [file, width, height]] of samples.entries()) {
            await page("Page.navigate", { url: links[index] });
            const player = "document.querySelector('.fourcms-playback :is(audio,video)')";
            await expect(`${player}?.src.includes('${file}') && document.readyState === 'complete'`);
            await expect(`${player}.paused && ${player}.controls && ${player}.preload === 'none'`);
            async function play() {
                const reply = await page("Runtime.evaluate", {
                    expression: `${player}.muted = true; ${player}.play()`,
                    userGesture: true, awaitPromise: true,
                });
                assert.ok(!reply.exceptionDetails, reply.exceptionDetails?.exception?.description);
            }
            const cover = file.split(".")[0] + ".jpg";
            const artwork = width ? player + ".poster" : "document.querySelector('.fourcms-playback img').src";
            assert.ok((await evaluate(artwork)).endsWith(cover), "Expected the current item's own preview");
            const source = await evaluate(player + ".src");
            await play();
            await expect(player + ".currentTime > 0");
            if (width) {
                assert.deepEqual(await evaluate(`[${player}.videoWidth, ${player}.videoHeight]`), [width, height]);
            }
            const error = "document.querySelector('[data-playback-error]').textContent";
            const retry = "document.querySelector('.fourcms-playback-retry')";
            async function activateRetry() {
                await evaluate(`${retry}.focus()`);
                const enter = { key: "Enter", code: "Enter", windowsVirtualKeyCode: 13 };
                await page("Input.dispatchKeyEvent", { ...enter, type: "keyDown", text: "\r", unmodifiedText: "\r" });
                await page("Input.dispatchKeyEvent", { ...enter, type: "keyUp" });
                await expect(`document.activeElement === ${player}`);
            }
            const retrySource = new URL(source);
            retrySource.searchParams.set("playback_check", index.toString());
            await page("Network.enable");
            await page("Network.setBlockedURLs", { urls: [retrySource.href] });
            try {
                await evaluate(`${player}.src = ${JSON.stringify(retrySource.href)}; ${player}.preload = 'auto'; ${player}.load()`);
                await expect(`${error}.length > 0 && !${retry}.hidden`);
                await activateRetry();
                await expect(`${player}.error && ${error}.length > 0 && !${retry}.hidden`);
            } finally {
                await page("Network.setBlockedURLs", { urls: [] });
            }
            await activateRetry();
            await expect(`${player}.currentTime > 0 && !${error} && ${retry}.hidden`);
        }
        console.log("Audio, landscape and portrait playback, failure and recovery passed.");
    }

    // Standalone notices have no scripts. Exercise the actual server-rendered
    // palette with a system preference opposite to the explicit gallery choice.
    const home = "http://4cms.localhost:8411/?l=deutsch";
    const notice = "http://4cms.localhost:8411/member.php?action=passwordreset&l=deutsch";
    const prefer = value => page("Emulation.setEmulatedMedia", {
        features: [{ name: "prefers-color-scheme", value }],
    });
    const scheme = "getComputedStyle(document.body).colorScheme";
    for (const choice of ["light", "dark", "system"]) {
        const os = choice === "dark" ? "light" : "dark";
        await prefer(os);
        await page("Page.navigate", { url: home });
        await expect("document.querySelector('[data-gallery-theme-control]')?.hidden === false");
        await evaluate(`(() => {
            const input = document.querySelector('input[data-gallery-theme][value="${choice}"]');
            input.checked = true;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        })()`);
        await expect(scheme + " === " + JSON.stringify(choice === "system" ? os : choice));
        await expect("!document.cookie.includes('fourcms_gallery_palette=')");
        const paper = await evaluate("getComputedStyle(document.body).backgroundColor");
        await page("Page.navigate", { url: notice });
        await expect("document.querySelector('.fourcms-recovery-main') && document.readyState === 'complete'");
        assert.equal(await evaluate("document.documentElement.getAttribute('data-gallery-theme')"), choice === "system" ? null : choice);
        assert.equal(await evaluate("getComputedStyle(document.body).backgroundColor"), paper);
        assert.equal(await evaluate("document.scripts.length"), 0);
        const changed = os === "light" ? "dark" : "light";
        await prefer(changed);
        await expect(scheme + " === " + JSON.stringify(choice === "system" ? changed : choice));
        console.log("Standalone palette passed for", choice);
    }
    // System just removed the session mirror. Simulate a retained browser choice
    // before the first ordinary gallery visit of another session.
    await evaluate("localStorage.setItem('fourcms.gallery.theme', 'dark')");
    await prefer("light");
    await page("Page.navigate", { url: home });
    await expect("document.querySelector('input[data-gallery-theme][value=\"dark\"]')?.checked === true");
    await page("Page.navigate", { url: notice });
    await expect("document.querySelector('.fourcms-recovery-main') && document.documentElement.dataset.galleryTheme === 'dark'");
    await expect(scheme + " === 'dark'");
    console.log("A regular gallery visit restores the saved palette for standalone pages");

    // The selected view and keyboard focus must remain separately visible.
    await page("Emulation.setEmulatedMedia", { features: [{ name: "forced-colors", value: "active" }] });
    await page("Page.navigate", { url: home });
    await expect("document.querySelector('.fourcms-image-views button')");
    await evaluate("document.querySelector('.fourcms-gallery-section-heading a').focus()");
    for (const type of ["keyDown", "keyUp"]) {
        await page("Input.dispatchKeyEvent", { type, key: "Tab", code: "Tab", windowsVirtualKeyCode: 9 });
    }
    await expect("document.activeElement.matches('.fourcms-image-views [data-view=grid]:focus-visible')");
    for (const type of ["keyDown", "keyUp"]) {
        await page("Input.dispatchKeyEvent", { type, key: " ", code: "Space", windowsVirtualKeyCode: 32 });
    }
    await expect(`document.activeElement.getAttribute('aria-pressed') === 'true'
        && parseFloat(getComputedStyle(document.activeElement).outlineWidth) >= 2
        && parseFloat(getComputedStyle(document.activeElement).borderWidth) >= 2`);
    await page("Emulation.setEmulatedMedia", { features: [] });
    await evaluate("document.querySelectorAll('.fourcms-gallery-section-heading a')[1].click()");
    await expect("document.querySelector('.fourcms-search-title [data-view=grid]')?.getAttribute('aria-pressed') === 'true'");
    await evaluate("document.querySelector('.fourcms-search-title [data-view=full]').click()");
    await expect("document.querySelector('.fourcms-search-matches .fourcms-gallery-image-author').offsetWidth > 0");
    console.log("Keyboard selection, forced colours and search view persistence passed");

    // Give two leaves the same name in this disposable document before enhancement.
    await page("Page.enable");
    const fixture = await page("Page.addScriptToEvaluateOnNewDocument", { source: `
        document.addEventListener('DOMContentLoaded', () => {
            // Exercise saved-image actions without touching a real account.
            const box = document.createElement('section');
            box.className = 'fourcms-gallery-lightbox-page';
            box.innerHTML = '<div class="fourcms-lightbox-toolbar"></div><div class="fourcms-lightbox-images"></div>';
            const grid = document.querySelector('.fourcms-gallery-grid').cloneNode(true);
            grid.querySelector('.fourcms-gallery-image-actions').innerHTML = '<form class="fourcms-gallery-lightbox-action">'
                + '<button class="fourcms-gallery-detail-action" type="button"><svg class="fourcms-lightbox-icon" width="18" height="18" aria-hidden="true"></svg>'
                + '<span class="fourcms-lightbox-label">Aus Merkliste entfernen</span></button></form>';
            box.lastElementChild.append(grid);
            document.querySelector('main').append(box);
            const tree = document.querySelector('.fourcms-gallery-category-tree');
            for (const suffix of [' A', ' B', ' C', ' D', ' E', '']) {
                const row = document.createElement('li');
                const link = document.createElement('a');
                link.href = '#fixture';
                link.textContent = 'Suchprobe' + suffix;
                row.append(link);
                tree.append(row);
            }
            for (const a of document.querySelectorAll('.fourcms-gallery-category-tree a')) {
                if (['Nahverkehr', 'Touren in Vorbereitung'].includes(a.textContent)) a.textContent = 'Studien';
            }
        }, { once: true });
    ` });
    await page("Page.navigate", { url: home });
    await expect("document.querySelector('.fourcms-album-filter')?.hidden === false");
    await page("Page.removeScriptToEvaluateOnNewDocument", { identifier: fixture.identifier });
    await evaluate("document.querySelector('.fourcms-gallery-header-search > summary').click()");
    await expect(`(() => {
        const dialog = document.querySelector('.fourcms-gallery-header-search');
        const input = dialog.querySelector('input[type=search]');
        input.value = 'suchprobe';
        input.dispatchEvent(new Event('input'));
        return dialog.querySelectorAll('li').length === 5
            && dialog.querySelector('li a').textContent === 'Suchprobe'
            && [...dialog.querySelectorAll('[role=status]')].some(item => item.textContent.includes('5 / 6'));
    })()`);
    const arrow = async (direction, keyCode) => {
        const key = "Arrow" + direction;
        for (const type of ["keyDown", "keyUp"]) {
            await page("Input.dispatchKeyEvent", { type, key, code: key, windowsVirtualKeyCode: keyCode });
        }
    };
    await arrow("Down", 40);
    await expect("document.activeElement === document.querySelector('.fourcms-gallery-header-search li:first-child a')");
    await arrow("Up", 38);
    await expect("document.activeElement === document.querySelector('.fourcms-gallery-header-search input[type=search]')");
    await escape();
    await expect(`(() => {
        const filter = document.querySelector('.fourcms-album-filter');
        const input = filter.querySelector('input');
        input.value = 'Studien';
        input.dispatchEvent(new Event('input'));
        const links = [...filter.querySelectorAll('a')];
        return links.length === 2 && links[0].href !== links[1].href
            && links.map(a => a.querySelector('small').textContent).join('|') === 'Stadt und Wege|Stadt und Wege › Fernwege';
    })()`);
    await evaluate(`
        document.querySelector('.fourcms-gallery-nav').open = true;
        document.querySelector('.fourcms-gallery-category-nav').open = true;
        document.querySelector('.fourcms-album-filter input').focus();
    `);
    await arrow("Down", 40);
    await arrow("Down", 40);
    await expect("document.activeElement === document.querySelector('.fourcms-album-filter li:nth-child(2) a')");
    await arrow("Up", 38);
    await arrow("Up", 38);
    await expect("document.activeElement === document.querySelector('.fourcms-album-filter input')");
    await escape();
    await expect("document.querySelector('.fourcms-album-filter input').value === ''");
    for (const width of [320, 1440]) {
        await page("Emulation.setDeviceMetricsOverride", { width, height: 850, deviceScaleFactor: 1, mobile: false });
        await expect(`(() => {
            const box = document.querySelector('.fourcms-gallery-lightbox-page');
            const action = box.querySelector('.fourcms-gallery-image-actions button');
            const buttons = box.querySelectorAll('.fourcms-image-views button');
            if (buttons.length !== 3) return false;
            for (const button of buttons) {
                button.click();
                const rect = action.getBoundingClientRect();
                if (!rect.width || rect.right > innerWidth || action.scrollWidth > action.clientWidth + 1) return false;
                const icon = action.querySelector(".fourcms-lightbox-icon");
                if (!icon || getComputedStyle(icon).display === "none") return false;
                if (rect.width < 44 || Math.abs(rect.width - rect.height) > 1) return false;
                const caption = action.closest('.fourcms-gallery-image-caption').getBoundingClientRect();
                if (Math.abs(rect.right - caption.right) > 1) return false;
                if (button.dataset.view !== "list" && Math.abs(rect.top - caption.top) > 1) return false;
            }
            return true;
        })()`);
    }
    console.log("Identically named albums retain distinct paths and destinations");

    await page("Page.navigate", { url: new URL("top.php?rank=rating&l=deutsch", home).href });
    await expect(`(() => {
        const values = [...document.querySelectorAll('.fourcms-ranking-card dl dd:first-of-type')]
            .filter(value => value.previousElementSibling?.textContent === 'Bewertung');
        return values.length > 0 && values.length <= 10
            && values.every(value => /^[0-5](?:\\.\\d+)? \\/ 5$/.test(value.textContent));
    })()`);
    for (const width of [320, 1440]) {
        await page("Emulation.setDeviceMetricsOverride", { width, height: 900, deviceScaleFactor: 1, mobile: false });
        await page("Page.navigate", { url: new URL("top.php?rank=votes&l=deutsch", home).href });
        await expect(`(() => {
            const grid = document.querySelector('.fourcms-ranking-grid');
            const controls = document.querySelector('.fourcms-ranking-toolbar .fourcms-image-views');
            if (!grid || !controls) return false;
            if (![...grid.querySelectorAll('dd')].some(value => value.textContent === 'Noch keine Bewertungen')) return false;
            const positions = () => [...grid.querySelectorAll('.fourcms-ranking-position')].map(rank => rank.textContent).join();
            const before = positions();
            for (const view of ['grid', 'list', 'full']) {
                const button = controls.querySelector('[data-view=' + view + ']');
                button.click();
                if (button.getAttribute('aria-pressed') !== 'true' || grid.dataset.view !== view
                    || positions() !== before || document.documentElement.scrollWidth > innerWidth) return false;
                const frames = [...grid.querySelectorAll('.fourcms-gallery-image-frame')];
                if (view === 'grid' && frames.some(frame => Math.abs(frame.offsetWidth - frame.offsetHeight) > 1)) return false;
                if (view === 'grid' && [...grid.children].some(card => Math.abs(card.offsetHeight - grid.firstElementChild.offsetHeight) > 1)) return false;
                if (view === 'grid' && [...grid.children].some(card => {
                    const kind = card.querySelector('.fourcms-gallery-media-kind');
                    if (!kind) return false;
                    const badge = kind.getBoundingClientRect();
                    const preview = card.querySelector('.fourcms-gallery-image-frame').getBoundingClientRect();
                    return badge.top < preview.top || badge.bottom > preview.bottom || badge.right > preview.right;
                })) return false;
                if ([...grid.children].some(card => {
                    const rank = card.querySelector('.fourcms-ranking-position');
                    const values = card.querySelector('.fourcms-ranking-values');
                    const selected = values.firstElementChild;
                    return rank.previousElementSibling.textContent.trim() !== 'Rang'
                        || rank.getBoundingClientRect().width !== 32
                        || selected.querySelector('dt').textContent !== 'Stimmen'
                        || parseFloat(getComputedStyle(selected.querySelector('dd')).fontSize) <= parseFloat(getComputedStyle(selected.querySelector('dt')).fontSize)
                        || values.scrollWidth > values.clientWidth + 1;
                })) return false;
                if (!frames.some(frame => {
                    const badge = frame.querySelector('.fourcms-gallery-new');
                    return badge?.offsetParent === frame && badge.textContent.trim();
                })) return false;
            }
            return before.split(',').length === 10;
        })()`);
    }
    console.log("Ranking view controls, square thumbnails and positioned new badges passed");

    await page("Network.enable");
    await page("Network.setBlockedURLs", { urls: ["*fourcms-gallery.js*"] });
    await page("Page.navigate", { url: home });
    await expect("document.querySelector('[data-gallery-theme-control]')?.hidden && document.readyState === 'complete'");
    for (const os of ["light", "dark"]) {
        await prefer(os);
        await expect(scheme + " === " + JSON.stringify(os));
    }
    await expect("document.querySelector('.fourcms-album-filter').hidden && document.querySelector('.fourcms-gallery-category-tree a')");
    await expect("!document.querySelector('.fourcms-image-views') && document.querySelector('.fourcms-gallery-image-author').offsetWidth > 0");
    await expect("getComputedStyle(document.querySelector('.fourcms-gallery-image-frame img')).objectFit === 'contain'");
    await evaluate("document.querySelector('.fourcms-gallery-header-search summary').click()");
    await expect("document.querySelector('#fourcms-gallery-search').offsetWidth > 0 && document.querySelector('.fourcms-gallery-search > a').href.includes('search.php')");
    console.log("Gallery follows system changes and retains category links without its script");
    await evaluate("document.querySelector('.fourcms-gallery-search > a').click()");
    await expect("location.hash === '#fourcms-search-keywords' && document.activeElement.id === 'fourcms-search-keywords'");
    await evaluate(`(() => {
        const input = document.activeElement;
        input.value = 'qzxvjfictionaltest';
        input.form.requestSubmit();
    })()`);
    await expect(`location.hash === '#fourcms-search-options'
        && document.activeElement.id === 'fourcms-search-options'
        && document.activeElement.getAttribute('aria-describedby') ===
            'fourcms-search-outcome-title fourcms-search-outcome-help'
        && document.querySelector('[data-search-outcome="no-matches"]')
        && document.querySelector('.fourcms-search-refine').open
        && document.querySelector('#fourcms-search-keywords').value === 'qzxvjfictionaltest'`);
    console.log("Advanced search field and empty search response focus passed without gallery scripts");

    // Test the server-rendered tiles without relying on stable demo IDs.
    await page("Page.navigate", { url: home });
    await expect("document.querySelector('.fourcms-gallery-category-grid') && document.readyState === 'complete'");
    for (const width of [320, 768, 1440]) {
        await page("Emulation.setDeviceMetricsOverride", { width, height: 850, deviceScaleFactor: 1, mobile: false });
        await expect(`(() => {
            const grid = document.querySelector('.fourcms-gallery-category-grid');
            const tiles = [...grid.querySelectorAll('.fourcms-gallery-category')];
            const empty = tiles.find(tile => tile.textContent.includes('Album ohne Bilder'));
            const branch = tiles.find(tile => tile.textContent.includes('Stadt und Wege'));
            const child = branch?.querySelector('.fourcms-gallery-category-sub a');
            const link = branch?.querySelector('h3 a');
            const art = link?.querySelector('.fourcms-category-art img');
            if (!art || !child || child.href === link.href || child.getBoundingClientRect().height < 44
                || !empty?.querySelector('svg')?.getBoundingClientRect().width
                || empty.querySelector('.fourcms-category-cover')) return false;
            link.focus();
            art.scrollIntoView({ block: 'center' });
            const rect = art.getBoundingClientRect();
            const hit = document.elementFromPoint(rect.x + rect.width / 2, rect.y + rect.height / 2);
            if (hit?.closest('a') !== link || getComputedStyle(link, '::after').outlineStyle === 'none') return false;
            const name = link.firstChild;
            const original = name.data;
            name.data = 'Lang'.repeat(35);
            const fits = grid.scrollWidth <= grid.clientWidth && link.parentElement.getBoundingClientRect().right
                <= link.querySelector('.fourcms-category-art').getBoundingClientRect().left;
            name.data = original;
            return fits;
        })()`);
    }
    console.log("Album artwork, empty folders, long titles and separate child links passed without gallery scripts");

    await page("Page.navigate", { url: album });
    await expect("document.querySelector('.fourcms-category-pagination [rel=next]')");
    await evaluate("document.querySelector('.fourcms-category-pagination [rel=next]').click()");
    await expect(`(() => {
        const grid = document.querySelector('.fourcms-category-images .fourcms-gallery-grid');
        return grid?.children.length === 1 && grid.firstElementChild.offsetWidth < grid.clientWidth
            && grid.querySelector('.fourcms-gallery-image-frame a[href*="page=2"]')
            && document.querySelector('.fourcms-category-pagination [rel=prev]')
            && !document.querySelector('.fourcms-image-views');
    })()`);
    console.log("Native pagination and card width passed on the short last album page");

    // The chart must work with just the server markup. Exercise sparse albums
    // by trimming this disposable document, leaving the demo database intact.
    for (const width of [320, 768, 1440]) {
        await page("Emulation.setDeviceMetricsOverride", { width, height: 900, deviceScaleFactor: 1, mobile: false });
        await page("Page.navigate", { url: new URL("top.php?rank=votes&l=deutsch", home).href });
        await expect("document.querySelectorAll('.fourcms-ranking-card').length === 10 && document.readyState === 'complete'");
        for (const count of [10, 3, 2, 1]) {
            const layout = await evaluate(`(() => {
                const grid = document.querySelector('.fourcms-ranking-grid');
                while (grid.children.length > ${count}) grid.lastElementChild.remove();
                const boxes = [...grid.children].map((card, index) => {
                    const rect = node => node.getBoundingClientRect();
                    const image = card.querySelector('img');
                    const frame = rect(image.parentElement);
                    const bounds = rect(card);
                    const clear = [...card.querySelectorAll('.fourcms-ranking-position,.fourcms-ranking-name,dl,.fourcms-ranking-credit')]
                        .every(node => rect(node).top >= frame.bottom - 1 || rect(node).left >= frame.right - 1);
                    return {
                        top: Math.round(frame.top),
                        valid: clear && frame.width > 0 && frame.height > 0 && frame.bottom <= bounds.bottom + 1
                            && frame.left >= bounds.left - 1 && frame.right <= bounds.right + 1
                            && getComputedStyle(image).objectFit === 'contain'
                            && Number(card.querySelector('.fourcms-ranking-position').textContent) === index + 1
                            && card.querySelectorAll('dt').length === 2,
                    };
                });
                return {
                    fits: document.documentElement.scrollWidth <= innerWidth,
                    valid: boxes.every(box => box.valid),
                    leaders: boxes.filter(box => box.top === boxes[0].top).length,
                };
            })()`);
            assert.deepEqual(layout, { fits: true, valid: true, leaders: width === 1440 ? Math.min(3, count) : 1 },
                `Ranking layout at ${width}px with ${count} entries: ${JSON.stringify(layout)}`);
        }
    }
    console.log("Ranking previews, placement, scores and sparse albums passed without gallery scripts");
} finally {
    browser.kill();
    await closed;
    await rm(profile, { recursive: true, force: true, maxRetries: 3, retryDelay: 100 });
}
