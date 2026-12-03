import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { runInNewContext } from "node:vm";

const source = readFileSync(new URL("../patches/fourcms-admin.js", import.meta.url), "utf8");
const key = "fourcms.acp.theme";
const fallback = `${key}.fallback`;

function events(properties) {
    const listeners = new Map();
    return {
        ...properties,
        addEventListener(type, callback) {
            listeners.set(type, callback);
        },
        emit(type, payload) {
            listeners.get(type)?.(payload);
        },
    };
}

function storage(values = {}, readOnly = false) {
    const data = new Map(Object.entries(values));
    return {
        getItem(name) {
            return data.get(name) ?? null;
        },
        setItem(name, value) {
            if (readOnly) {
                throw new Error("Storage write denied");
            }
            data.set(name, value);
        },
        removeItem(name) {
            data.delete(name);
        },
    };
}

function boot(localStorage, sessionStorage) {
    const root = { dataset: {} };
    const wrapper = { hidden: true };
    const appearance = events({ value: "system", closest: () => wrapper });
    const media = events({ matches: false });
    const viewport = events({ matches: false });
    const sidebar = { open: true };
    const window = events({
        localStorage,
        sessionStorage,
        matchMedia: rule => rule.includes("color-scheme") ? media : viewport,
    });
    const document = events({
        documentElement: root,
        querySelector: rule => rule.includes("select") ? appearance : sidebar,
    });

    runInNewContext(source, { window, document, localStorage, sessionStorage });
    assert.equal(wrapper.hidden, true);
    document.emit("DOMContentLoaded");
    assert.equal(wrapper.hidden, false);

    return {
        root: root.dataset,
        media,
        viewport,
        sidebar,
        window,
        select(value) {
            appearance.value = value;
            appearance.emit("change");
        },
    };
}

const shared = storage();
const first = boot(shared, storage());
assert.equal(first.root.fourcmsTheme, "system");
first.media.matches = true;
first.media.emit("change");
assert.equal(first.root.bsTheme, "dark");
first.select("light");
assert.equal(first.root.bsTheme, "light");
assert.equal(boot(shared, storage()).root.fourcmsTheme, "light");
shared.removeItem(key);
first.window.emit("pageshow");
assert.equal(first.root.fourcmsTheme, "system");
assert.equal(first.root.bsTheme, "dark");
shared.setItem(key, "dark");
first.window.emit("storage", { key });
assert.equal(first.root.fourcmsTheme, "dark");
first.viewport.matches = true;
first.viewport.emit("change");
assert.equal(first.sidebar.open, false);

const previous = storage({ [key]: "dark" });
const migrated = storage();
assert.equal(boot(migrated, previous).root.bsTheme, "dark");
assert.equal(migrated.getItem(key), "dark");
assert.equal(previous.getItem(key), null);

const superseded = storage({ [key]: "dark" });
const current = storage({ [key]: "light" });
assert.equal(boot(current, superseded).root.fourcmsTheme, "light");
current.removeItem(key);
assert.equal(boot(current, superseded).root.fourcmsTheme, "system");

const stale = storage({ [key]: "light" }, true);
const tab = storage();
boot(stale, tab).select("dark");
assert.equal(tab.getItem(fallback), "dark");
assert.equal(boot(stale, tab).root.bsTheme, "dark");

const denied = new Proxy({}, {
    get() {
        throw new Error("Storage inaccessible");
    },
});
const volatile = boot(stale, denied);
volatile.select("dark");
volatile.window.emit("pageshow");
assert.equal(volatile.root.bsTheme, "dark");
const noStorage = boot(denied, denied);
assert.equal(noStorage.root.fourcmsTheme, "system");
noStorage.select("dark");
noStorage.window.emit("pageshow");
assert.equal(noStorage.root.bsTheme, "dark");

console.log("ACP theme: system changes, explicit settings, persistence, BFCache restore, cross-context events, legacy migration and denied storage passed.");
