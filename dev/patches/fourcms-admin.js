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

    function currentNavigationItem(nav) {
        const active = nav.querySelector("a[aria-current]");
        return active?.getClientRects().length ? active : nav.querySelector(".fourcms-acp-group-active > summary");
    }

    function revealNavigationItem(nav, item, center = false) {
        if (!item || !nav.clientHeight) return;
        const link = item.getBoundingClientRect();
        const viewport = nav.getBoundingClientRect();
        if (center || link.top < viewport.top || link.bottom > viewport.bottom) {
            nav.scrollTop += link.top - viewport.top - (nav.clientHeight - link.height) / 2;
        }
    }

    // Move the original navigation so permissions, plugin links and expanded
    // groups stay identical across layouts. Native details remains the fallback.
    function enableDrawer(sidebar, toggle, compact) {
        const nav = sidebar.querySelector("nav");
        if (!nav || !window.HTMLDialogElement?.prototype.showModal) return;
        const drawer = document.createElement("dialog");
        drawer.className = "fourcms-acp-drawer";
        const title = nav.getAttribute("aria-label");
        drawer.setAttribute("aria-label", title);
        const bar = document.createElement("div");
        bar.textContent = title;
        const close = document.createElement("button");
        close.type = "button";
        close.textContent = "×";
        close.setAttribute("aria-label", {
            de: "Menü schließen", es: "Cerrar menú",
        }[(root.lang || "").split("-")[0]] || "Close menu");
        bar.append(close);
        drawer.append(bar);
        sidebar.append(drawer);

        let drawerScroll = null;
        const rememberScroll = () => {
            if (drawer.open) drawerScroll = nav.scrollTop;
        };
        nav.addEventListener("scroll", rememberScroll);

        const dismiss = () => {
            if (!drawer.contains(nav)) return;
            const focused = document.activeElement;
            rememberScroll();
            drawer.close();
            drawer.before(nav);
            sidebar.open = !compact.matches;
            if (compact.matches) toggle.focus({ preventScroll: true });
            else if (nav.contains(focused)) focused.focus({ preventScroll: true });
            else (currentNavigationItem(nav) ?? nav.querySelector("a"))?.focus({ preventScroll: true });
        };
        close.addEventListener("click", dismiss);
        drawer.addEventListener("cancel", event => {
            event.preventDefault();
            dismiss();
        });
        drawer.addEventListener("click", event => {
            if (event.target !== drawer) return;
            const rect = drawer.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX >= rect.right) dismiss();
        });
        compact.addEventListener("change", dismiss);
        const sync = () => {
            if (!compact.matches || !sidebar.open) return dismiss();
            if (drawer.open) return;
            drawer.append(nav);
            drawer.showModal();
            close.focus({ preventScroll: true });

            if (drawerScroll !== null) {
                nav.scrollTop = drawerScroll;
                return;
            }
            revealNavigationItem(nav, currentNavigationItem(nav), true);
        };
        // Open in the activation task, before the inline menu can shift the page.
        toggle.addEventListener("click", event => {
            if (!compact.matches) return;
            event.preventDefault();
            sidebar.open = true;
            sync();
        });
        sidebar.addEventListener("toggle", sync);
        drawer.addEventListener("close", () => {
            if (!drawer.open) dismiss();
        });
    }

    function enablePageSearch(sidebar) {
        const tools = document.querySelector(".fourcms-acp-tools");
        const nav = sidebar.querySelector("nav");
        if (!tools || !nav) return;

        const [label, countLabel, empty] = {
            de: ["Verwaltungsseite suchen", "Seiten", "Keine passende Verwaltungsseite gefunden."],
            es: ["Buscar en la administración", "Páginas", "No se encontró ninguna página."],
        }[(root.lang || "").split("-")[0]] || ["Find an admin page", "Pages", "No matching admin page."];
        const fold = text => text.toLowerCase().normalize("NFD").replace(/\p{M}/gu, "").replaceAll("ß", "ss");

        // Use only the destinations rendered for this account, including plugins.
        // Keep group names searchable even when the corresponding menu is closed.
        let section = "";
        const entries = [];
        for (const item of nav.querySelectorAll("summary, .fourcms-acp-subheading, a.fourcms-acp-link")) {
            const name = item.textContent.trim();
            if (!item.matches("a")) {
                section = item.matches("summary") ? "" : name;
                continue;
            }
            const group = item.closest("details.fourcms-acp-group")?.querySelector("summary");
            const path = group ? [group.textContent.trim(), section].filter(Boolean).join(" › ") : "";
            entries.push({ item, name, path, key: fold(name), context: fold(path) });
        }
        if (!entries.length) return;

        const box = document.createElement("div");
        box.className = "fourcms-page-search";
        box.setAttribute("role", "search");
        box.setAttribute("aria-label", label);
        const input = document.createElement("input");
        input.type = "search";
        input.className = "form-control";
        input.placeholder = label;
        input.autocomplete = "off";
        input.setAttribute("aria-label", label);
        input.setAttribute("aria-controls", "fourcms-page-matches");
        const panel = document.createElement("div");
        panel.className = "fourcms-page-results";
        panel.hidden = true;
        const status = document.createElement("p");
        status.setAttribute("role", "status");
        const list = document.createElement("ul");
        list.id = "fourcms-page-matches";
        panel.append(status, list);
        box.append(input, panel);
        const compact = window.matchMedia("(width < 980px)");
        const toggle = document.createElement("button");
        toggle.type = "button";
        toggle.className = "fourcms-page-toggle";
        toggle.setAttribute("aria-controls", "fourcms-page-search");
        box.id = "fourcms-page-search";
        tools.before(toggle, box);
        const closeLabel = { de: "Suche schließen", es: "Cerrar búsqueda" }[(root.lang || "").split("-")[0]] || "Close search";
        function showCompact(open) {
            const expanded = compact.matches && open;
            box.hidden = compact.matches && !expanded;
            toggle.hidden = !compact.matches;
            toggle.setAttribute("aria-expanded", String(expanded));
            toggle.setAttribute("aria-label", expanded ? closeLabel : label);
            toggle.title = expanded ? closeLabel : label;
            tools.parentElement.classList.toggle("fourcms-search-open", expanded);
            if (!open) panel.hidden = true;
        }
        toggle.addEventListener("click", () => {
            showCompact(box.hidden);
            if (!box.hidden) input.focus();
        });
        toggle.addEventListener("keydown", event => {
            if (event.key === "Escape" && !box.hidden && !event.isComposing && !event.defaultPrevented) {
                event.preventDefault();
                showCompact(false);
            }
        });
        compact.addEventListener("change", () => {
            const transfer = document.activeElement === toggle;
            showCompact(transfer || box.contains(document.activeElement));
            if (transfer) input.focus();
        });
        showCompact(false);

        function update() {
            const query = fold(input.value.trim());
            list.replaceChildren();
            panel.hidden = !query;
            status.textContent = "";
            if (!query) return;
            const words = query.split(/\s+/);
            const rank = entry => entry.key === query ? 0 : entry.key.startsWith(query) ? 1 : 2;
            const matches = entries.filter(entry =>
                words.every(word => entry.key.includes(word) || entry.context.includes(word))
            ).sort((a, b) => rank(a) - rank(b));
            for (const { item, name, path } of matches) {
                const row = document.createElement("li");
                const link = document.createElement("a");
                link.href = item.href;
                link.textContent = name;
                if (path) {
                    const trail = document.createElement("small");
                    trail.textContent = path;
                    link.append(trail);
                }
                row.append(link);
                list.append(row);
            }
            status.textContent = matches.length ? countLabel + " · " + matches.length : empty;
            list.scrollTop = 0;
        }

        input.addEventListener("input", update);
        input.addEventListener("click", () => { if (panel.hidden) update(); });
        input.addEventListener("focus", update);
        box.addEventListener("keydown", event => {
            if (event.isComposing || event.defaultPrevented) return;
            if (event.key === "Escape") {
                event.preventDefault();
                if (compact.matches) {
                    showCompact(false);
                    toggle.focus();
                } else {
                    input.focus();
                    panel.hidden = true;
                }
                return;
            }
            if (event.target === input && ["ArrowDown", "Enter"].includes(event.key)) {
                event.preventDefault();
                if (panel.hidden) update();
                list.querySelector("a")?.focus();
            } else if (list.contains(event.target) && ["ArrowDown", "ArrowUp"].includes(event.key)) {
                event.preventDefault();
                const row = event.target.closest("li");
                if (event.key === "ArrowDown") row.nextElementSibling?.querySelector("a").focus();
                else (row.previousElementSibling?.querySelector("a") || input).focus();
            }
        });
        const dismiss = event => {
            if (!box.contains(event.target) && !toggle.contains(event.target)) showCompact(false);
        };
        document.addEventListener("focusin", dismiss);
        document.addEventListener("click", dismiss);
    }

    // Store only presentation choices. Session details start closed on each new tab.
    function rememberDashboardPanels(dashboard) {
        for (const panel of dashboard.querySelectorAll("details[data-dashboard-panel]")) {
            const name = panel.dataset.dashboardPanel;
            const key = "fourcms.acp.dashboard." + name;
            const storage = name === "activity" ? "sessionStorage" : "localStorage";
            try {
                const saved = window[storage].getItem(key);
                if (saved === "open" || saved === "closed") panel.open = saved === "open";
            } catch {
                // Native disclosure controls work even if the browser denies storage.
            }
            // The native toggle event can arrive after an immediate reload.
            // Observe the attribute so the choice is saved in the same turn.
            const observer = new MutationObserver(() => {
                try {
                    window[storage].setItem(key, panel.open ? "open" : "closed");
                } catch {
                    // Keep the current page usable when preferences cannot be saved.
                }
            });
            observer.observe(panel, { attributes: true, attributeFilter: ["open"] });
        }
    }

    function enableMediaPending(status) {
        const form = status.closest("form");
        let submitter;
        let pending = false;
        form.addEventListener("submit", event => {
            if (event.defaultPrevented) return;
            if (pending) {
                event.preventDefault();
                return;
            }
            pending = true;
            submitter = event.submitter;
            submitter?.setAttribute("aria-disabled", "true");
            status.textContent = status.dataset.fourcmsMediaPending;
        });
        // A back/forward restore can reuse the submitted document.
        window.addEventListener("pageshow", () => {
            if (!pending) return;
            submitter?.removeAttribute("aria-disabled");
            status.textContent = "";
            pending = false;
        });
    }

    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll("[data-fourcms-media-pending]").forEach(enableMediaPending);
        const dashboard = document.querySelector(".fourcms-dashboard");
        if (dashboard) rememberDashboardPanels(dashboard);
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
            enablePageSearch(sidebar);
            const nav = sidebar.querySelector("nav");
            const compact = window.matchMedia("(width < 980px)");
            const toggle = sidebar.querySelector(".fourcms-acp-menu");

            enableDrawer(sidebar, toggle, compact);
            const adapt = () => {
                const focused = document.activeElement;
                if (compact.matches && sidebar.contains(focused)) {
                    toggle.focus({ preventScroll: true });
                }
                sidebar.open = !compact.matches;
                if (!compact.matches && nav) {
                    const destination = currentNavigationItem(nav) ?? nav.querySelector(".fourcms-acp-overview");
                    if (focused === toggle) destination?.focus({ preventScroll: true });
                    revealNavigationItem(nav, nav.contains(document.activeElement) ? document.activeElement : destination);
                }
            };
            compact.addEventListener("change", adapt);
            adapt();

            sidebar.addEventListener("keydown", event => {
                if (event.key === "Escape" && compact.matches && sidebar.open && !sidebar.querySelector("dialog[open]")) {
                    toggle.focus();
                    sidebar.open = false;
                    event.preventDefault();
                }
            });
        }
    });
})();
