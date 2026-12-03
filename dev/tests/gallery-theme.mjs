import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { runInNewContext } from "node:vm";

const source = readFileSync(new URL("../patches/fourcms-gallery.js", import.meta.url), "utf8");
const key = "fourcms.gallery.theme";
const location = new URL("https://example.invalid/gallery/details.php?image_id=5");
const script = new URL("templates/default_960px/fourcms-gallery.js?v=2", location).href;

function boot(saved, { tab = null, blocked = false, src = script } = {}) {
    const events = {};
    const writes = [];
    const root = { dataset: {}, classList: { toggle() {} } };
    const document = {
        currentScript: { src },
        documentElement: root,
        addEventListener() {},
        set cookie(value) {
            if (blocked) throw new Error("Cookies unavailable");
            writes.push(value);
        },
    };
    const window = {
        localStorage: { getItem: name => name === key ? saved : null },
        sessionStorage: { getItem: name => name === key + ".fallback" ? tab : null },
        matchMedia: () => ({ matches: false, addEventListener() {} }),
        addEventListener(type, handler) { events[type] = handler; },
    };
    runInNewContext(source, { document, window, location, URL });
    return {
        root, writes,
        change(value) {
            saved = value;
            events.storage({ key });
        },
    };
}

const gallery = boot("dark");
const scope = "; Path=/gallery/member.php; SameSite=Lax; Secure";
assert.deepEqual(gallery.writes, ["fourcms_gallery_palette=dark" + scope]);
gallery.change("light");
assert.equal(gallery.writes.at(-1), "fourcms_gallery_palette=light" + scope);
for (const value of ["system", null, "unknown"]) {
    gallery.change(value);
    assert.equal(gallery.writes.at(-1), "fourcms_gallery_palette=" + scope + "; Max-Age=0");
}
const tab = boot("light", { tab: "dark" });
assert.equal(tab.root.dataset.galleryTheme, "dark");
assert.deepEqual(tab.writes, ["fourcms_gallery_palette=light" + scope]);
assert.equal(boot("dark", { blocked: true }).root.dataset.galleryTheme, "dark");
assert.deepEqual(boot("dark", { src: "https://static.invalid/gallery.js" }).writes, []);
console.log("Gallery palette scope, HTTPS, storage changes, tab fallback and unavailable cookies passed.");
