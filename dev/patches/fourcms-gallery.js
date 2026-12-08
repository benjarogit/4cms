(() => {
    const storageKey = "fourcms.gallery.theme";
    const fallbackKey = `${storageKey}.fallback`;
    const modes = new Set(["system", "light", "dark"]);
    const system = window.matchMedia("(prefers-color-scheme: dark)");
    const root = document.documentElement;
    const scriptUrl = document.currentScript?.src;
    let mode = "system";
    let transient = false;
    let selector;
    let themeInputs = [];

    const fold = text => text.toLowerCase().normalize("NFD").replace(/\p{M}/gu, "").replaceAll("ß", "ss");

    function albumEntries(tree) {
        // Use only links already visible to this visitor. A branch's first link
        // opens the branch itself and gets its name from the enclosing summary.
        return Array.from(tree.querySelectorAll("a"), link => {
            const path = [];
            let branch = link.closest("details.fourcms-gallery-category-branch");
            if (branch?.querySelector("a") !== link) path.push(link.textContent.trim());
            while (branch) {
                path.unshift(branch.querySelector("summary").textContent.trim());
                branch = branch.parentElement.closest("details.fourcms-gallery-category-branch");
            }
            const key = fold(path.join(" "));
            const name = path.pop();
            return { link, key, name, foldedName: fold(name), parent: path.join(" › ") };
        });
    }

    function renderAlbumMatches(results, entries, query, limit = Infinity) {
        results.replaceChildren();
        if (!query) return 0;
        const terms = query.split(/\s+/);
        const matches = entries.filter(entry => terms.every(term => entry.key.includes(term)));
        if (Number.isFinite(limit)) {
            // Keep the menu order within each group, including duplicate names.
            matches.sort((a, b) => Number(b.foldedName === query) - Number(a.foldedName === query));
        }
        for (const entry of matches.slice(0, limit)) {
            const row = document.createElement("li");
            const link = entry.link.cloneNode(false);
            link.removeAttribute("aria-label");
            link.textContent = entry.name;
            if (entry.parent) {
                const trail = document.createElement("small");
                trail.textContent = entry.parent;
                link.append(trail);
            }
            row.append(link);
            results.append(row);
        }
        return matches.length;
    }

    function enableAlbumResultKeys(input, results) {
        const plainKey = event => !event.isComposing && !event.defaultPrevented &&
            !event.altKey && !event.ctrlKey && !event.metaKey && !event.shiftKey;

        input.addEventListener("keydown", event => {
            if (event.key !== "ArrowDown" || !plainKey(event) || results.hidden) return;
            const first = results.querySelector("a");
            if (!first) return;
            event.preventDefault();
            first.focus();
        });
        results.addEventListener("keydown", event => {
            if (!["ArrowDown", "ArrowUp"].includes(event.key) || !plainKey(event)) return;
            const links = [...results.querySelectorAll("li a")];
            const index = links.indexOf(event.target);
            if (index < 0) return;
            event.preventDefault();
            if (event.key === "ArrowDown") links[index + 1]?.focus();
            else (links[index - 1] || input).focus();
        });
    }

    function enableHeaderSearch(entries) {
        const disclosure = document.querySelector(".fourcms-gallery-header-search");
        if (!disclosure) return;
        const panel = disclosure.querySelector(".fourcms-header-search-panel");
        const form = panel.querySelector("form");
        const input = form.querySelector('input[type="search"]');
        const submit = form.querySelector('[type="submit"]');
        const summary = disclosure.querySelector("summary");
        const [all, images, albums, waiting, empty, unavailable] = {
            de: ["Alle Ergebnisse", "Passende Bilder", "Passende Kategorien", "Bilder werden gesucht …",
                "Keine passenden Bildtitel.", "Bildvorschläge sind gerade nicht verfügbar."],
            es: ["Todos los resultados", "Imágenes relacionadas", "Categorías relacionadas", "Buscando imágenes …",
                "No hay títulos de imágenes coincidentes.", "Las sugerencias de imágenes no están disponibles."],
        }[root.lang.split("-")[0]] || ["All results", "Matching images", "Matching categories", "Finding images …",
            "No matching image titles.", "Image suggestions are currently unavailable."];

        const suggestions = document.createElement("div");
        suggestions.className = "fourcms-header-search-suggestions";
        const status = document.createElement("p");
        status.setAttribute("role", "status");
        const imageList = document.createElement("ul");
        imageList.setAttribute("aria-label", images);
        imageList.className = "fourcms-header-image-results";
        const albumList = document.createElement("ul");
        albumList.setAttribute("aria-label", albums);
        const albumStatus = document.createElement("p");
        albumStatus.setAttribute("role", "status");
        suggestions.append(status, imageList, albumStatus, albumList);
        panel.append(suggestions);
        disclosure.dataset.searchEnhanced = "";
        summary.setAttribute("aria-controls", panel.id);
        const endpoint = new URL(form.getAttribute("action"), document.baseURI);
        endpoint.hash = "";
        endpoint.searchParams.set("action", "imagesuggestions");

        let timer;
        let pending;
        function stop() {
            window.clearTimeout(timer);
            pending?.abort();
            pending = undefined;
        }
        function renderImages(rows) {
            for (const {title, album, url, preview} of rows) {
                const row = document.createElement("li");
                const link = document.createElement("a");
                link.href = url;
                const visual = document.createElement(preview ? "img" : "span");
                visual.className = "fourcms-search-preview";
                if (preview) {
                    visual.src = preview;
                    visual.alt = "";
                    visual.decoding = "async";
                } else {
                    visual.setAttribute("aria-hidden", "true");
                    visual.replaceChildren(summary.querySelector("svg").cloneNode(true));
                }
                const text = document.createElement("span");
                text.textContent = title;
                const category = document.createElement("small");
                category.textContent = album;
                text.append(category);
                link.append(visual, text);
                row.append(link);
                imageList.append(row);
            }
        }
        async function findImages(query) {
            const request = new AbortController();
            pending = request;
            endpoint.searchParams.set("q", query);
            status.textContent = waiting;
            try {
                const response = await fetch(endpoint, {signal: request.signal, cache: "no-store"});
                if (!response.ok) throw new Error("Image suggestions unavailable");
                const rows = await response.json();
                if (pending !== request) return;
                renderImages(rows);
                status.textContent = imageList.childElementCount ? images : empty;
            } catch {
                if (pending === request) status.textContent = unavailable;
            }
        }
        function update() {
            stop();
            const query = input.value.trim();
            submit.textContent = query ? all : summary.getAttribute("aria-label");
            imageList.replaceChildren();
            const albumTotal = renderAlbumMatches(albumList, entries, fold(query), 5);
            const albumCount = albumList.childElementCount;
            albumStatus.textContent = albumCount
                ? albums + " · " + (albumTotal > albumCount ? albumCount + " / " + albumTotal : albumCount)
                : "";
            status.textContent = "";
            const length = Array.from(query).length;
            if (length >= 2 && length <= 80 && endpoint.origin === location.origin && "fetch" in window
                && "AbortController" in window) {
                timer = window.setTimeout(() => void findImages(query), 240);
            }
        }
        input.addEventListener("input", event => { if (!event.isComposing) update(); });
        input.addEventListener("compositionend", update);
        disclosure.addEventListener("toggle", () => {
            if (disclosure.open) update();
            else stop();
        });
        summary.addEventListener("click", event => {
            event.preventDefault();
            disclosure.open = !disclosure.open;
            if (disclosure.open) input.focus();
        });
        enableAlbumResultKeys(input, suggestions);
    }

    function enableAlbumBranches(tree) {
        const language = root.lang.toLowerCase().split("-")[0];
        const label = language === "de" ? "Unteralben von" : language === "es" ? "Subálbumes de" : "Subalbums of";
        // Index the original paths first. Reuse the server link so its URL,
        // current-page marker and permission scope survive the layout change.
        for (const branch of tree.querySelectorAll("details.fourcms-gallery-category-branch")) {
            const toggle = branch.querySelector(":scope > summary");
            const row = branch.querySelector(":scope > ul > li:first-child");
            const link = row?.querySelector(":scope > a");
            if (!toggle || !link) continue;
            const name = toggle.textContent.trim();
            link.textContent = name;
            link.removeAttribute("aria-label");
            branch.before(link);
            row.remove();
            const caption = document.createElement("span");
            caption.textContent = label + " " + name;
            toggle.replaceChildren(caption);
            toggle.title = caption.textContent;
            branch.parentElement.classList.add("fourcms-album-parent");
        }
        tree.addEventListener("keydown", event => {
            if (event.key !== "Escape" || event.isComposing || event.defaultPrevented) return;
            const branch = event.target.closest(".fourcms-album-parent")
                ?.querySelector(":scope > details[open]") || event.target.closest(".fourcms-gallery-category-branch[open]");
            if (!branch) return;
            event.preventDefault();
            branch.open = false;
            branch.querySelector("summary").focus();
        });
    }

    function enableAlbumFilter(panel, entries) {
        const filter = panel?.querySelector(".fourcms-album-filter");
        const tree = panel?.querySelector(".fourcms-gallery-category-tree");
        if (!filter || !tree || entries.length < 2) return;
        const input = filter.querySelector("input");
        const clear = filter.querySelector("button");
        const status = filter.querySelector('[role="status"]');
        const results = filter.querySelector("ul");

        function update() {
            const query = fold(input.value.trim());
            clear.hidden = !input.value;
            tree.hidden = Boolean(query);
            renderAlbumMatches(results, entries, query);
            const count = results.childElementCount;
            results.hidden = !count;
            status.textContent = !query ? "" : count ? status.dataset.count + " · " + count : status.dataset.empty;
        }
        function reset() {
            input.value = "";
            update();
            input.focus();
        }
        input.addEventListener("input", update);
        enableAlbumResultKeys(input, results);
        clear.addEventListener("click", reset);
        panel.addEventListener("keydown", event => {
            if (event.isComposing) return;
            if (event.key === "Escape" && input.value) {
                event.preventDefault();
                reset();
            } else if (event.key === "Enter" && event.target === input) {
                event.preventDefault();
                results.querySelector("a")?.focus();
            }
        });
        update();
        filter.hidden = false;
    }

    function read(storage, key) {
        try {
            const value = window[storage].getItem(key);
            return { available: true, mode: modes.has(value) ? value : null };
        } catch {
            return { available: false, mode: null };
        }
    }

    // The two script-free notices live at member.php. Keep tab-only preferences
    // in the tab and never put a user identifier or a URL query in this cookie.
    function mirrorPalette(value) {
        if (!scriptUrl) return;
        try {
            const member = new URL("../../member.php", scriptUrl);
            if (member.origin !== location.origin || member.pathname.includes(";")) return;
            const explicit = value === "dark" || value === "light";
            const secure = location.protocol === "https:" ? "; Secure" : "";
            document.cookie = "fourcms_gallery_palette=" + (explicit ? value : "")
                + "; Path=" + member.pathname + "; SameSite=Lax" + secure + (explicit ? "" : "; Max-Age=0");
        } catch {
            // Cookies are optional. The notices follow the OS when no choice reaches PHP.
        }
    }

    function followStorage() {
        const local = read("localStorage", storageKey);
        const tab = read("sessionStorage", fallbackKey);
        if (local.available) mirrorPalette(local.mode);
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
        for (const input of themeInputs) {
            input.checked = input.value === mode;
        }
    }

    function store(value) {
        let saved = false;
        transient = false;
        try {
            window.localStorage.setItem(storageKey, value);
            saved = true;
            mirrorPalette(value);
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

    // Reuse the decoded thumbnail. A small decorative canvas needs no second
    // image request, pixel readback or original-file access.
    function frameArtwork(item, preview) {
        const media = item.querySelector(".fourcms-gallery-spotlight-media");
        const image = media?.querySelector("img");
        if (!image) return;
        function paint() {
            if (!image.naturalWidth || !image.naturalHeight) return;
            media.classList.toggle("is-wide", image.naturalWidth / image.naturalHeight >= 1.2);
            const canvas = document.createElement("canvas");
            canvas.width = 96;
            canvas.height = 64;
            canvas.className = "fourcms-feature-backdrop";
            canvas.setAttribute("aria-hidden", "true");
            const context = canvas.getContext("2d");
            if (!context) return;
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            media.prepend(canvas);
            if (preview) {
                const scale = 96 / Math.max(image.naturalWidth, image.naturalHeight);
                const tile = document.createElement("canvas");
                tile.width = Math.max(1, Math.round(image.naturalWidth * scale));
                tile.height = Math.max(1, Math.round(image.naturalHeight * scale));
                tile.setAttribute("aria-hidden", "true");
                const tileContext = tile.getContext("2d");
                if (tileContext) {
                    tileContext.drawImage(image, 0, 0, tile.width, tile.height);
                    preview.append(tile);
                    preview.classList.add("has-preview");
                }
            }
        }
        if (image.complete && image.naturalWidth) paint();
        else image.addEventListener("load", paint, { once: true });
    }

    function enableImageViews() {
        const template = document.querySelector("#fourcms-image-views");
        if (!template?.content) return;
        const grids = [];
        const switches = [];
        const key = "fourcms.gallery.imageView";
        function show(view) {
            for (const grid of grids) grid.dataset.view = view;
            for (const button of switches) {
                button.setAttribute("aria-pressed", String(button.dataset.view === view));
            }
        }
        const views = ["grid", "list", "full"];
        for (const grid of document.querySelectorAll(".fourcms-gallery-grid, .fourcms-ranking-grid")) {
            if (!grid.querySelector(".fourcms-gallery-image-card, .fourcms-ranking-card")) continue;
            // A one-item album already has a dedicated, uncropped presentation.
            const album = grid.closest(".fourcms-category-images");
            if (album && grid.children.length === 1 && !album.querySelector(".fourcms-category-pagination")) continue;
            const section = grid.closest(".fourcms-gallery-section, .fourcms-gallery-search-page, .fourcms-gallery-lightbox-page, .fourcms-rankings");
            const heading = section?.querySelector(".fourcms-gallery-section-heading, .fourcms-category-image-heading, .fourcms-search-title, .fourcms-lightbox-toolbar, .fourcms-ranking-toolbar");
            if (!heading) continue;
            for (const label of grid.querySelectorAll(".fourcms-gallery-image-caption h3, .fourcms-gallery-image-album, .fourcms-gallery-image-author, .fourcms-ranking-name, .fourcms-ranking-credit > *")) {
                if (!label.hasAttribute("title")) label.title = label.textContent.trim();
            }
            const control = template.content.firstElementChild.cloneNode(true);
            for (const button of control.querySelectorAll("button")) {
                switches.push(button);
                button.addEventListener("click", () => {
                    // Changing both home shelves can move the second switch.
                    const top = button.getBoundingClientRect().top;
                    show(button.dataset.view);
                    window.scrollBy(0, button.getBoundingClientRect().top - top);
                    try {
                        sessionStorage.setItem(key, button.dataset.view);
                    } catch {
                        // The current page still works with storage disabled.
                    }
                });
            }
            grids.push(grid);
            const pageSize = heading.querySelector(":scope > .fourcms-gallery-browse-form");
            if (pageSize && !heading.matches(".fourcms-lightbox-toolbar")) pageSize.before(control);
            else heading.append(control);
        }
        if (!grids.length) return;
        function restore() {
            try {
                const view = sessionStorage.getItem(key);
                show(views.includes(view) ? view : "grid");
            } catch {
                show(grids[0].dataset.view || "grid");
            }
        }
        restore();
        window.addEventListener("pageshow", event => {
            if (event.persisted) restore();
        });
    }

    function enableRotation(stage, controls, status, advance) {
        const region = stage.closest("section");
        const motion = matchMedia("(prefers-reduced-motion: reduce)");
        const labels = {
            de: ["Diashow starten", "Diashow anhalten"],
            es: ["Iniciar presentación", "Pausar presentación"],
        }[root.lang.split("-")[0]] || ["Start slideshow", "Pause slideshow"];
        const toggle = document.createElement("button");
        toggle.type = "button";
        toggle.className = "fourcms-feature-play";
        const icon = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        icon.setAttribute("viewBox", "0 0 24 24");
        icon.setAttribute("width", "20");
        icon.setAttribute("height", "20");
        icon.setAttribute("fill", "currentColor");
        icon.setAttribute("aria-hidden", "true");
        icon.setAttribute("focusable", "false");
        const shape = document.createElementNS(icon.namespaceURI, "path");
        icon.append(shape);
        toggle.append(icon);
        const track = document.createElement("span");
        track.className = "fourcms-feature-time";
        track.setAttribute("aria-hidden", "true");
        const fill = document.createElement("span");
        track.append(fill);
        controls.prepend(toggle, track);

        // The visible clock is also the timer. Pausing preserves the remaining time.
        const clock = fill.animate([{ transform: "scaleX(0)" }, { transform: "scaleX(1)" }],
            { duration: 8000, fill: "both" });
        let enabled = !region.hasAttribute("data-feature-return") && !motion.matches && !region.contains(document.activeElement);
        let visible = false;
        let touching = false;
        let hovering = region.matches(":hover") && matchMedia("(hover: hover)").matches;
        const running = () => enabled && visible && !hovering && !touching && !document.hidden;
        function sync() {
            const title = labels[Number(enabled)];
            if (toggle.title !== title) {
                toggle.title = title;
                toggle.setAttribute("aria-label", title);
                shape.setAttribute("d", enabled ? "M7 5h3v14H7zM14 5h3v14h-3z" : "m8 5 11 7-11 7z");
                status.setAttribute("aria-live", enabled ? "off" : "polite");
            }
            if (running()) clock.play();
            else clock.pause();
        }
        function stop() {
            enabled = false;
            clock.currentTime = 0;
            sync();
        }
        clock.onfinish = () => {
            if (clock.playState !== "finished") return;
            if (running()) advance(1);
            clock.currentTime = 0;
            sync();
        };
        toggle.addEventListener("click", () => {
            enabled = !enabled;
            hovering = false;
            sync();
        });
        region.addEventListener("focusin", event => {
            if (event.target !== toggle || toggle.matches(":focus-visible")) stop();
        });
        // Freeze the timer from first touch until the last finger leaves, even
        // when a vertical scroll or a pinch cancels slide selection.
        for (const type of ["touchstart", "touchend", "touchcancel"]) {
            region.addEventListener(type, event => {
                touching = event.touches.length > 0;
                sync();
            }, { passive: true });
        }
        region.addEventListener("pointerenter", event => {
            hovering = event.pointerType === "mouse";
            sync();
        });
        region.addEventListener("pointerleave", () => { hovering = false; sync(); });
        document.addEventListener("visibilitychange", sync);
        motion.addEventListener("change", stop);
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            sync();
        }).observe(region);
        sync();
        return stop;
    }

    function enableSwipe(stage, advance) {
        let start;
        stage.addEventListener("touchstart", event => {
            start = event.touches.length === 1 ? event.touches[0] : null;
        }, { passive: true });
        stage.addEventListener("touchcancel", () => { start = null; });
        stage.addEventListener("touchend", event => {
            if (!start || event.touches.length) return;
            const end = event.changedTouches[0];
            const dx = end.clientX - start.clientX;
            const dy = end.clientY - start.clientY;
            start = null;
            if (Math.abs(dx) < 48 || Math.abs(dx) < 2 * Math.abs(dy)) return;
            // Suppress the synthetic link click only for a deliberate horizontal swipe.
            if (event.cancelable) event.preventDefault();
            const forward = stage.matches(":dir(rtl)") ? dx > 0 : dx < 0;
            advance(forward ? 1 : -1);
        }, { passive: false });
    }

    function enablePreview() {
        const stage = document.querySelector(".fourcms-feature-stage");
        const options = document.querySelector("#fourcms-feature-options");
        const controls = document.querySelector(".fourcms-feature-controls");
        const heading = document.getElementById("fourcms-gallery-random");
        const label = document.querySelector(".fourcms-gallery-discovery")?.getAttribute("aria-label");
        const status = controls?.querySelector('[role="status"]');
        if (!stage || !options?.content || !status || !heading || !label) return;

        const slides = new Map();
        for (const item of [stage.firstElementChild, ...options.content.children]) {
            const title = item?.querySelector("h3 a");
            const caption = title?.closest(".fourcms-gallery-spotlight-caption");
            if (!caption) continue;
            // Links in an inert template have no page base URL until inserted.
            const url = new URL(title.getAttribute("href"), document.baseURI);
            const id = url.searchParams.get("image_id") || url.href;
            if (slides.has(id)) continue;
            slides.set(id, item);
            if (slides.size === 6) break;
        }
        if (slides.size < 2) {
            if (stage.firstElementChild) frameArtwork(stage.firstElementChild);
            return;
        }

        const items = [...slides.values()];
        heading.textContent = label;
        // Reserve space for the longest caption so the controls stay under the pointer.
        stage.replaceChildren(...items);
        const picker = document.createElement("div");
        picker.className = "fourcms-feature-picker";
        picker.setAttribute("role", "tablist");
        picker.setAttribute("aria-label", {
            de: "Vorgestelltes Medium auswählen",
            es: "Seleccionar contenido destacado",
        }[root.lang.split("-")[0]] || "Select featured media");
        const choices = items.map((item, index) => {
            const button = document.createElement("button");
            button.type = "button";
            button.id = "fourcms-feature-tab-" + (index + 1);
            button.setAttribute("role", "tab");
            item.id = "fourcms-feature-slide-" + (index + 1);
            item.setAttribute("role", "tabpanel");
            item.setAttribute("aria-labelledby", button.id);
            button.setAttribute("aria-controls", item.id);
            const title = item.querySelector("h3").textContent.trim();
            button.title = title;
            button.setAttribute("aria-label", (index + 1) + " / " + items.length + " · " + title);
            button.addEventListener("click", () => show(index));
            picker.append(button);
            frameArtwork(item, button);
            return button;
        });
        let stopRotation = () => {};
        controls.insertBefore(picker, controls.querySelector(":scope > button[data-step]"));
        picker.addEventListener("keydown", event => {
            if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            const index = choices.indexOf(event.target);
            if (index < 0) return;
            const forward = picker.matches(":dir(rtl)") ? -1 : 1;
            let target;
            switch (event.key) {
                case "ArrowLeft": target = index - forward; break;
                case "ArrowRight": target = index + forward; break;
                case "Home": target = 0; break;
                case "End": target = items.length - 1; break;
                default: return;
            }
            event.preventDefault();
            show(target);
            choices[current].focus();
        });
        let current = 0;
        function show(index, manual = true) {
            if (manual) stopRotation();
            current = (index + items.length) % items.length;
            const item = items[current];
            const moveFocus = stage.contains(document.activeElement) && !item.contains(document.activeElement);
            items.forEach((slide, position) => {
                slide.inert = slide !== item;
                choices[position].setAttribute("aria-selected", String(position === current));
                choices[position].tabIndex = position === current ? 0 : -1;
            });
            if (moveFocus) choices[current].focus({ preventScroll: true });
            status.textContent = (current + 1) + " / " + items.length;
            const name = document.createElement("span");
            name.className = "sr-only";
            name.textContent = " · " + item.querySelector("h3").textContent;
            status.append(name);
        }
        for (const button of controls.querySelectorAll("button[data-step]")) {
            button.addEventListener("click", () => show(current + Number(button.dataset.step)));
        }
        show(0, false);
        controls.hidden = false;
        enableSwipe(stage, delta => show(current + delta));
        if (typeof Element.prototype.animate === "function" && "IntersectionObserver" in window) {
            stopRotation = enableRotation(stage, controls, status, delta => show(current + delta, false));
        }
    }

    function enableCommentComposer() {
        const composer = document.getElementById("fourcms-write-comment");
        if (!composer) return;
        const summary = composer.querySelector("summary");
        document.querySelector("[data-comment-open]")?.addEventListener("click", () => {
            composer.open = true;
            summary.focus({ preventScroll: true });
        });
        const preview = document.getElementById("fourcms-comment-preview");
        if (preview) {
            // Let the browser reach the form fragment before moving focus to the result.
            window.addEventListener("load", () => requestAnimationFrame(() => preview.focus()), { once: true });
        }
        const text = composer.querySelector("textarea");
        const clearPreview = () => {
            if (preview) preview.hidden = true;
        };
        text.addEventListener("input", clearPreview);

        const toolbar = composer.querySelector("[data-comment-toolbar]");
        if (!toolbar) return;
        const address = composer.querySelector(".fourcms-comment-address");
        const url = address.querySelector("input");
        const urlError = address.querySelector("small");
        let addressButton;
        let addressSelection;

        const selection = () => [text.selectionStart, text.selectionEnd];
        const replace = (range, start, content, end) => {
            text.focus();
            text.setRangeText(start + content + end, ...range);
            clearPreview();
            const first = range[0] + start.length;
            text.setSelectionRange(first, first + content.length);
        };
        const closeAddress = () => {
            addressButton?.setAttribute("aria-expanded", "false");
            addressButton = undefined;
            address.hidden = true;
            url.disabled = true;
            url.value = "";
            url.removeAttribute("aria-invalid");
            url.removeAttribute("aria-describedby");
            urlError.hidden = true;
        };
        const insertAddress = () => {
            let parsed;
            try {
                parsed = new URL(url.value.trim());
            } catch {
                // Report malformed addresses alongside unsupported protocols.
            }
            if (!parsed || !["https:", "http:"].includes(parsed.protocol)) {
                url.setAttribute("aria-invalid", "true");
                url.setAttribute("aria-describedby", urlError.id);
                urlError.hidden = false;
                url.focus();
                return;
            }
            const href = parsed.href.replace(/['"]/g, character => character === "'" ? "%27" : "%22");
            const label = text.value.slice(...addressSelection);
            if (addressButton.dataset.commentAddress === "image") {
                replace(addressSelection, "[img]", href, "[/img]");
            } else {
                replace(addressSelection, `[url=${href}]`, label || href, "[/url]");
            }
            closeAddress();
        };
        toolbar.addEventListener("click", event => {
            const button = event.target.closest("button");
            if (!button) return;
            const range = selection();
            const tag = button.dataset.commentTag;
            if (tag) {
                closeAddress();
                const selected = text.value.slice(...range);
                const content = tag === "list"
                    ? selected.split(/\r?\n/).map(line => `[*]${line}[/*]`).join("\n")
                    : selected;
                replace(range, `[${tag}]`, content, `[/${tag}]`);
            } else if (button === addressButton) {
                closeAddress();
            } else {
                closeAddress();
                addressButton = button;
                addressSelection = range;
                button.setAttribute("aria-expanded", "true");
                address.hidden = false;
                url.disabled = false;
                url.focus();
            }
        });
        const cancelAddress = () => {
            addressButton.focus();
            closeAddress();
        };
        address.querySelector("[data-comment-insert]").addEventListener("click", insertAddress);
        address.querySelector("[data-comment-cancel]").addEventListener("click", cancelAddress);
        address.addEventListener("keydown", event => {
            if (event.isComposing) return;
            if (event.key === "Enter" && event.target === url) {
                event.preventDefault();
                insertAddress();
            } else if (event.key === "Escape") {
                event.preventDefault();
                cancelAddress();
            }
        });
        toolbar.hidden = false;
    }

    function enableFeedCopy() {
        const feed = document.querySelector("[data-gallery-feed]");
        if (!feed) return;

        const link = feed.querySelector("a");
        const button = feed.querySelector("[data-gallery-feed-copy]");
        const manual = feed.querySelector("[data-gallery-feed-manual]");
        const address = manual.querySelector("input");
        const status = feed.querySelector("[data-gallery-feed-copied]");
        let timer;

        // One transient message in the suite snackbar; the footer region stays as a
        // fallback when the shared helper did not load.
        const announce = message => {
            if (typeof window.fourcmsSnackbar === "function") {
                status.textContent = "";
                window.fourcmsSnackbar(message, "info");
                return;
            }
            status.textContent = message;
            timer = setTimeout(() => { status.textContent = ""; }, 3000);
        };

        button.addEventListener("click", async () => {
            if (button.hasAttribute("aria-disabled")) return;
            button.setAttribute("aria-disabled", "true");
            clearTimeout(timer);
            status.textContent = "";
            try {
                await navigator.clipboard.writeText(link.href);
                manual.hidden = true;
                announce(status.dataset.galleryFeedCopied);
            } catch {
                address.value = link.href;
                manual.hidden = false;
                if (document.activeElement === button) {
                    address.focus();
                    address.select();
                }
            } finally {
                button.removeAttribute("aria-disabled");
            }
        });
        button.hidden = false;
    }

    document.addEventListener("DOMContentLoaded", () => {
        const control = document.querySelector("[data-gallery-theme-control]");
        if (control) {
            selector = control.querySelector("select[data-gallery-theme]");
            themeInputs = [...control.querySelectorAll("input[type=radio][data-gallery-theme]")];
            apply();
            control.hidden = false;
            selector?.addEventListener("change", () => {
                if (modes.has(selector.value)) {
                    mode = selector.value;
                    store(mode);
                }
                apply();
            });
            for (const input of themeInputs) {
                input.addEventListener("change", () => {
                    if (input.checked && modes.has(input.value)) {
                        mode = input.value;
                        store(mode);
                    }
                    apply();
                });
            }
        }

        const menu = document.querySelector(".fourcms-gallery-nav");
        if (menu) {
            const mobile = window.matchMedia("(width < 960px)");
            const toggle = menu.querySelector("summary");
            const adapt = () => {
                const focused = document.activeElement;
                if (mobile.matches && menu.contains(focused)) toggle.focus();
                menu.open = !mobile.matches;
                if (!mobile.matches && focused === toggle) {
                    menu.querySelector("nav summary, nav a")?.focus();
                }
            };
            menu.dataset.enhanced = "";
            menu.addEventListener("keydown", event => {
                if (mobile.matches && menu.open && event.key === "Escape" && !event.defaultPrevented && !event.isComposing) {
                    event.preventDefault();
                    menu.open = false;
                    toggle.focus();
                }
            });
            const dismissMenu = event => {
                if (mobile.matches && menu.open && !menu.contains(event.target)) menu.open = false;
            };
            document.addEventListener("click", dismissMenu);
            document.addEventListener("focusin", dismissMenu);
            mobile.addEventListener("change", adapt);
            adapt();
        }
        const panel = document.querySelector(".fourcms-gallery-category-panel");
        const tree = panel?.querySelector(".fourcms-gallery-category-tree");
        const entries = tree ? albumEntries(tree) : [];
        if (tree) enableAlbumBranches(tree);
        enableHeaderSearch(entries);
        enableAlbumFilter(panel, entries);
        const disclosures = [...document.querySelectorAll(
            ".fourcms-gallery-header-search, .fourcms-gallery-user-panel, .fourcms-gallery-category-nav, "
                + ".fourcms-language-selector, .fourcms-detail-download-options",
        )];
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
                if (event.key === "Escape" && disclosure.open && !event.defaultPrevented && !event.isComposing) {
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
        enableCommentComposer();
        enableFeedCopy();
        enablePlayback();
        enablePreview();
        enableImageViews();
    });

    function enablePlayback() {
        const [retryLabel, loading, connection, pressPlay] = {
            de: ["Wiedergabe erneut versuchen", "Die Wiedergabe wird erneut gestartet.",
                "Die Verbindung wurde während der Wiedergabe unterbrochen.", "Wähle Wiedergabe, um zu starten."],
            es: ["Reintentar la reproducción", "Se está reiniciando la reproducción.",
                "La conexión se interrumpió durante la reproducción.", "Pulsa reproducir para empezar."],
        }[root.lang.split("-")[0]] || ["Try playback again", "Trying to play again.",
            "The media connection was interrupted.", "Press Play to start."];

        for (const player of document.querySelectorAll(".fourcms-playback :is(audio, video)")) {
            const status = player.parentElement.querySelector("[data-playback-error]");
            if (!status) continue;

            const retry = document.createElement("button");
            retry.type = "button";
            retry.className = "fourcms-playback-retry";
            retry.textContent = retryLabel;
            retry.hidden = true;
            status.after(retry);

            let activeRetry = null;
            const hideRetry = () => {
                if (document.activeElement === retry) player.focus({ preventScroll: true });
                retry.hidden = true;
            };
            const showError = () => {
                const error = player.error;
                if (!error) return;
                activeRetry = null;
                if (error.code === MediaError.MEDIA_ERR_ABORTED) {
                    status.textContent = "";
                    hideRetry();
                    return;
                }
                status.textContent = error.code === MediaError.MEDIA_ERR_NETWORK ? connection : status.dataset.playbackError;
                retry.hidden = false;
            };
            retry.addEventListener("click", () => {
                const attempt = {};
                activeRetry = attempt;
                hideRetry();
                status.textContent = loading;
                player.load();
                player.play().catch(error => {
                    if (activeRetry !== attempt) return;
                    if (player.error) {
                        showError();
                    } else {
                        activeRetry = null;
                        if (error.name === "NotAllowedError" || error.name === "AbortError") {
                            status.textContent = error.name === "NotAllowedError" ? pressPlay : "";
                        } else {
                            status.textContent = status.dataset.playbackError;
                            retry.hidden = false;
                        }
                    }
                });
            });
            player.addEventListener("error", showError);
            player.addEventListener("playing", () => {
                activeRetry = null;
                status.textContent = "";
                hideRetry();
            });
            showError();
        }
    }
})();
