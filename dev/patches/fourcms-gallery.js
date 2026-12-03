(() => {
    const storageKey = "fourcms.gallery.theme";
    const fallbackKey = `${storageKey}.fallback`;
    const modes = new Set(["system", "light", "dark"]);
    const system = window.matchMedia("(prefers-color-scheme: dark)");
    const root = document.documentElement;
    let mode = "system";
    let transient = false;
    let selector;

    function read(storage, key) {
        try {
            const value = window[storage].getItem(key);
            return { available: true, mode: modes.has(value) ? value : null };
        } catch {
            return { available: false, mode: null };
        }
    }

    function followStorage() {
        const local = read("localStorage", storageKey);
        const tab = read("sessionStorage", fallbackKey);
        if (local.available || tab.available) {
            mode = tab.mode ?? local.mode ?? "system";
        }
        apply();
    }

    function apply() {
        const dark = mode === "dark" || (mode === "system" && system.matches);
        root.classList.toggle("dark", dark);
        root.dataset.galleryTheme = dark ? "dark" : "light";
        root.dataset.fourcmsGalleryMode = mode;
        if (selector) {
            selector.value = mode;
        }
    }

    function store(value) {
        let saved = false;
        transient = false;
        try {
            window.localStorage.setItem(storageKey, value);
            saved = true;
        } catch {
            // Some browsing contexts deny persistent storage.
        }
        try {
            if (saved) {
                window.sessionStorage.removeItem(fallbackKey);
            } else {
                window.sessionStorage.setItem(fallbackKey, value);
            }
        } catch {
            transient = !saved;
        }
    }

    followStorage();
    system.addEventListener("change", apply);
    window.addEventListener("storage", event => {
        if (event.key === storageKey || event.key === null) {
            transient = false;
            followStorage();
        }
    });
    window.addEventListener("pageshow", () => {
        if (!transient) {
            followStorage();
        }
    });

    document.addEventListener("DOMContentLoaded", () => {
        selector = document.querySelector("select[data-gallery-theme]");
        const control = selector?.closest("[data-gallery-theme-control]");
        if (control) {
            apply();
            control.hidden = false;
            selector.addEventListener("change", () => {
                if (modes.has(selector.value)) {
                    mode = selector.value;
                    store(mode);
                }
                apply();
            });
        }

        const menu = document.querySelector(".fourcms-gallery-nav");
        if (menu) {
            const mobile = window.matchMedia("(max-width: 860px)");
            const adapt = () => { menu.open = !mobile.matches; };
            mobile.addEventListener("change", adapt);
            adapt();
        }
        const disclosures = [...document.querySelectorAll(".fourcms-gallery-header-search, .fourcms-gallery-category-nav")];
        for (const disclosure of disclosures) {
            const toggle = disclosure.querySelector("summary");
            const input = disclosure.querySelector('input[type="search"]');
            disclosure.addEventListener("toggle", () => {
                if (!disclosure.open) return;
                for (const other of disclosures) {
                    if (other !== disclosure) other.open = false;
                }
                if (document.activeElement === toggle) input?.focus();
            });
            disclosure.addEventListener("keydown", event => {
                if (event.key === "Escape" && disclosure.open) {
                    event.preventDefault();
                    disclosure.open = false;
                    toggle.focus();
                }
            });
        }
        const closeDisclosuresOutside = event => {
            for (const disclosure of disclosures) {
                if (disclosure.open && !disclosure.contains(event.target)) disclosure.open = false;
            }
        };
        document.addEventListener("click", closeDisclosuresOutside);
        document.addEventListener("focusin", closeDisclosuresOutside);
        const refresh = document.querySelector("[data-gallery-captcha-refresh]");
        if (refresh) {
            refresh.hidden = false;
            refresh.addEventListener("click", () => window.new_captcha_image());
        }
    });
})();
