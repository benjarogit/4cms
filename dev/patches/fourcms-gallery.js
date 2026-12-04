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
    function frameArtwork(item) {
        const media = item.querySelector(".fourcms-gallery-spotlight-media");
        const image = media?.querySelector('img:not([src*="/icons/"])');
        if (!image) return;
        function paint() {
            if (!image.naturalWidth || !image.naturalHeight) return;
            const canvas = document.createElement("canvas");
            canvas.width = 96;
            canvas.height = 64;
            canvas.className = "fourcms-feature-backdrop";
            canvas.setAttribute("aria-hidden", "true");
            const context = canvas.getContext("2d");
            if (!context) return;
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            media.prepend(canvas);
        }
        if (image.complete && image.naturalWidth) paint();
        else image.addEventListener("load", paint, { once: true });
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
            const action = document.createElement("a");
            action.className = "fourcms-feature-view";
            action.href = url.href;
            action.textContent = stage.dataset.viewLabel;
            caption.append(action);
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
        // Images in template content only begin loading after insertion.
        items.forEach(frameArtwork);
        const picker = document.createElement("div");
        picker.className = "fourcms-feature-picker";
        const choices = items.map((item, index) => {
            const button = document.createElement("button");
            button.type = "button";
            const title = item.querySelector("h3").textContent.trim();
            button.title = title;
            button.setAttribute("aria-label", (index + 1) + " / " + items.length + " · " + title);
            button.addEventListener("click", () => show(index));
            picker.append(button);
            return button;
        });
        status.after(picker);
        picker.addEventListener("keydown", event => {
            if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            const index = choices.indexOf(event.target);
            if (index < 0) return;
            let target;
            switch (event.key) {
                case "ArrowLeft": target = index - 1; break;
                case "ArrowRight": target = index + 1; break;
                case "Home": target = 0; break;
                case "End": target = items.length - 1; break;
                default: return;
            }
            event.preventDefault();
            show(target);
            choices[current].focus();
        });
        let current = 0;
        function show(index) {
            current = (index + items.length) % items.length;
            const item = items[current];
            items.forEach((slide, position) => {
                slide.inert = slide !== item;
                choices[position].setAttribute("aria-current", String(position === current));
            });
            status.textContent = (current + 1) + " / " + items.length;
            const name = document.createElement("span");
            name.className = "sr-only";
            name.textContent = " · " + item.querySelector("h3").textContent;
            status.append(name);
        }
        for (const button of controls.querySelectorAll("button[data-step]")) {
            button.addEventListener("click", () => show(current + Number(button.dataset.step)));
        }
        show(0);
        controls.hidden = false;
    }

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
                if (mobile.matches && menu.open && event.key === "Escape" && !event.defaultPrevented) {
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
        enablePreview();
    });
})();
