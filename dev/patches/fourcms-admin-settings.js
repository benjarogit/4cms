(() => {
    const finder = document.querySelector(".fourcms-settings-finder");
    const form = document.querySelector(".fourcms-settings-form");
    if (!finder || !form) return;

    function createPageSizePreview(preview) {
        if (!preview) return null;
        const limits = JSON.parse(preview.dataset.limits);
        const [increment, rows, steps] = Object.keys(limits).map(key => form.elements.namedItem(`setting_item[${key}]`));
        const values = preview.querySelector("[data-page-size-values]");
        const invalid = preview.querySelector("[data-page-size-invalid]");
        const defaultOutput = preview.querySelector("[data-page-size-default]");
        const choicesOutput = preview.querySelector("[data-page-size-choices]");
        const controls = [increment, rows, steps];
        function updatePageSizes() {
            const numbers = controls.map(control => {
                const text = control.value.replace(/^[ \t\n\r\v\0]+|[ \t\n\r\v\0]+$/g, "");
                return /^\d{1,10}$/.test(text) ? Number(text) : NaN;
            });
            const valid = Object.values(limits).every(([min, max], i) => numbers[i] >= min && numbers[i] <= max);
            values.hidden = !valid;
            invalid.hidden = valid;
            if (!valid) return;
            const [size, defaultRows, count] = numbers;
            const defaultSize = size * defaultRows;
            const sizes = count > 0
                ? [...new Set([defaultSize, ...Array.from({ length: count }, (_, index) => size * (index + 1))])].sort((a, b) => a - b)
                : [];
            defaultOutput.textContent = defaultSize;
            choicesOutput.textContent = sizes.length <= 1 ? preview.dataset.hidden
                : sizes.length > 8 ? sizes.slice(0, 7).join(", ") + ", … " + sizes.at(-1) : sizes.join(", ");
        }
        controls.forEach(control => control.addEventListener("input", updatePageSizes));
        return updatePageSizes;
    }

    const updatePageSizes = createPageSizePreview(form.querySelector("[data-page-size-preview]"));

    const input = finder.querySelector("input");
    const clear = finder.querySelector("button");
    const status = finder.querySelector("[data-count]");
    const list = finder.querySelector("ul");
    const notice = finder.querySelector(".fourcms-settings-unsaved");
    const normalize = text => text.normalize("NFKD").toLowerCase()
        .replace(/\p{M}/gu, "").replaceAll("ß", "ss").replace(/[_-]/g, " ");
    const entries = [...list.children].map(item => ({
        item,
        text: normalize(item.textContent + " " + item.querySelector("a").hash.slice("#settings-".length)),
    }));

    function search() {
        const query = normalize(input.value).trim();
        const words = query.split(/\s+/);
        let count = 0;
        for (const entry of entries) {
            entry.item.hidden = !query || !words.every(word => entry.text.includes(word));
            if (!entry.item.hidden) count++;
        }
        list.hidden = count === 0;
        list.scrollTop = 0;
        clear.hidden = !input.value;
        status.textContent = !query ? "" : count ? status.dataset.count + " · " + count : status.dataset.empty;
    }

    function reset() {
        input.value = "";
        search();
        input.focus();
    }

    function focusSetting() {
        const target = document.getElementById(location.hash.slice(1));
        if (!target || !form.contains(target)) return;
        const control = target.matches("fieldset")
            ? target.querySelector("input:checked") || target.querySelector("input")
            : target;
        control?.focus({preventScroll: true});
        target.scrollIntoView({block: "center"});
    }

    input.addEventListener("input", search);
    clear.addEventListener("click", reset);
    finder.addEventListener("keydown", event => {
        if (event.isComposing || event.defaultPrevented ||
            event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
        if (event.key === "Escape" && input.value) {
            event.preventDefault();
            reset();
            return;
        }

        const fromInput = event.target === input && ["ArrowDown", "Enter"].includes(event.key);
        const fromResult = list.contains(event.target) && ["ArrowDown", "ArrowUp"].includes(event.key);
        if (!fromInput && !fromResult) return;

        const matches = [...list.querySelectorAll("li:not([hidden]) a")];
        if (fromInput) {
            if (!matches.length) return;
            event.preventDefault();
            matches[0].focus();
        } else {
            event.preventDefault();
            const position = matches.indexOf(event.target);
            if (event.key === "ArrowDown") matches[position + 1]?.focus();
            else (matches[position - 1] || input).focus();
        }
    });
    list.addEventListener("click", event => {
        const anchor = event.target.closest('a[href^="#"]');
        if (!anchor || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        input.value = "";
        search();
        // A repeated jump to the same field does not fire hashchange.
        if (location.hash === anchor.hash) {
            event.preventDefault();
            focusSetting();
        }
    });
    window.addEventListener("hashchange", focusSetting);

    function changed(control) {
        if (control.type === "checkbox" || control.type === "radio") {
            return control.checked !== control.defaultChecked;
        }
        if (control.tagName === "SELECT" && control.multiple) {
            const selected = [...control.selectedOptions].map(option => option.value).sort().join("\u0000");
            const initial = [...control.options].filter(option => option.defaultSelected)
                .map(option => option.value).sort().join("\u0000");
            return selected !== initial;
        }
        if (control.tagName === "SELECT") {
            const initial = [...control.options].findIndex(option => option.defaultSelected);
            return control.selectedIndex !== (control.options.length ? Math.max(0, initial) : -1);
        }
        return control.value !== control.defaultValue;
    }

    function warn(event) {
        event.preventDefault();
        event.returnValue = true;
    }

    function trackChanges() {
        const dirty = form.hasAttribute("data-returned-input") ||
            [...form.querySelectorAll('input:not([type="hidden"]), select, textarea')].some(changed);
        notice.hidden = !dirty;
        if (dirty) window.addEventListener("beforeunload", warn);
        else window.removeEventListener("beforeunload", warn);
    }

    form.addEventListener("input", trackChanges);
    form.addEventListener("change", trackChanges);
    form.addEventListener("submit", () => window.removeEventListener("beforeunload", warn));
    // History traversal can restore form controls after pageshow without input events.
    window.addEventListener("pageshow", () => setTimeout(() => {
        search();
        trackChanges();
        updatePageSizes?.();
    }, 0));
    finder.hidden = false;
    search();
    trackChanges();
    focusSetting();
    updatePageSizes?.();
})();
