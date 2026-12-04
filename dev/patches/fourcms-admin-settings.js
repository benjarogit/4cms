(() => {
    const finder = document.querySelector(".fourcms-settings-finder");
    const form = document.querySelector(".fourcms-settings-form");
    if (!finder || !form) return;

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
    }, 0));
    finder.hidden = false;
    search();
    trackChanges();
    focusSetting();
})();
