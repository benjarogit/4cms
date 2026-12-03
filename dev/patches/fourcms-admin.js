(() => {
    const storageKey = "fourcms.acp.theme";
    const fallbackKey = "fourcms.acp.theme.fallback";
    const preferences = new Set(["system", "light", "dark"]);
    const systemTheme = window.matchMedia("(prefers-color-scheme: dark)");
    const root = document.documentElement;
    let preferred = "system";
    let volatileOverride = false;
    let appearance;

    function readStorage(storage, key) {
        try {
            const value = window[storage].getItem(key);
            return { available: true, value: preferences.has(value) ? value : null };
        } catch {
            return { available: false, value: null };
        }
    }

    function readPreference() {
        const fallback = readStorage("sessionStorage", fallbackKey);
        const shared = readStorage("localStorage", storageKey);
        return fallback.value ?? shared.value ?? (fallback.available || shared.available ? "system" : null);
    }

    function applyTheme() {
        const resolved = preferred === "system" ? (systemTheme.matches ? "dark" : "light") : preferred;
        root.dataset.fourcmsTheme = preferred;
        root.dataset.bsTheme = resolved;
        if (appearance) {
            appearance.value = preferred;
        }
    }

    function savePreference(value) {
        let persisted = false;
        volatileOverride = false;
        try {
            localStorage.setItem(storageKey, value);
            persisted = true;
        } catch {
            // Fall back to the current tab if this origin cannot store a preference.
        }
        try {
            if (persisted) {
                sessionStorage.removeItem(fallbackKey);
            } else {
                sessionStorage.setItem(fallbackKey, value);
            }
            sessionStorage.removeItem(storageKey);
        } catch {
            // The selected mode remains active for the current page.
            volatileOverride = !persisted;
        }
    }

    const previous = readStorage("sessionStorage", storageKey).value;
    const shared = readStorage("localStorage", storageKey).value;
    const fallback = readStorage("sessionStorage", fallbackKey).value;
    if (previous !== null && shared === null && fallback === null) {
        savePreference(previous);
        preferred = previous;
    } else {
        preferred = readPreference() ?? preferred;
        if (previous !== null) {
            try {
                sessionStorage.removeItem(storageKey);
            } catch {
                // The current preference can still be applied with storage read-only.
            }
        }
    }
    applyTheme();
    systemTheme.addEventListener("change", applyTheme);
    window.addEventListener("storage", event => {
        if (event.key === storageKey || event.key === null) {
            volatileOverride = false;
            preferred = readPreference() ?? preferred;
            applyTheme();
        }
    });
    window.addEventListener("pageshow", () => {
        if (!volatileOverride) {
            preferred = readPreference() ?? preferred;
        }
        applyTheme();
    });

    document.addEventListener("DOMContentLoaded", () => {
        appearance = document.querySelector("select[data-acp-theme]");
        if (appearance) {
            const control = appearance.closest("[data-acp-theme-control]");
            applyTheme();
            if (control) {
                control.hidden = false;
            }
            appearance.addEventListener("change", () => {
                if (preferences.has(appearance.value)) {
                    preferred = appearance.value;
                    savePreference(preferred);
                }
                applyTheme();
            });
        }

        const sidebar = document.querySelector(".fourcms-acp-sidebar");
        if (sidebar) {
            const compact = window.matchMedia("(max-width: 760px)");
            const openGroup = () => sidebar.querySelector(".fourcms-acp-group[open]");
            const adapt = () => {
                const group = openGroup();
                const hasFocus = sidebar.contains(document.activeElement);
                if (group) {
                    group.open = false;
                }
                sidebar.open = !compact.matches;
                if (hasFocus) {
                    const target = compact.matches
                        ? sidebar.querySelector(".fourcms-acp-menu")
                        : (group?.querySelector("summary") ?? sidebar.querySelector(".fourcms-acp-overview"));
                    target?.focus();
                }
            };
            compact.addEventListener("change", adapt);
            adapt();

            const closeOutside = event => {
                const group = openGroup();
                if (group && !group.contains(event.target)) {
                    group.open = false;
                }
                if (compact.matches && sidebar.open && !sidebar.contains(event.target)) {
                    sidebar.open = false;
                }
            };
            document.addEventListener("pointerdown", closeOutside);
            document.addEventListener("focusin", closeOutside);
            sidebar.addEventListener("keydown", event => {
                if (event.key !== "Escape") {
                    return;
                }
                const group = openGroup();
                const disclosure = group && group.contains(event.target)
                    ? group
                    : (compact.matches && sidebar.open ? sidebar : null);
                if (disclosure) {
                    disclosure.open = false;
                    disclosure.querySelector("summary").focus();
                    event.preventDefault();
                }
            });
        }
    });
})();
