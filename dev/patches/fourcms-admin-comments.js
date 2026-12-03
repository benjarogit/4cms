(() => {
    for (const form of document.querySelectorAll("[data-fourcms-bulk], [data-comments-bulk]")) {
        const selectAll = form.querySelector("[data-fourcms-select-all], [data-comments-select-all]");
        const rows = [...form.querySelectorAll('[data-fourcms-select-row], input[name="deletecomments[]"]')];
        const label = selectAll?.closest("label");
        if (!selectAll || !label || rows.length === 0) {
            continue;
        }

        const count = form.querySelector("[data-fourcms-selected]");
        const submit = count ? form.querySelector('button[type="submit"]') : null;
        const updateSelection = () => {
            const selected = rows.filter((checkbox) => checkbox.checked).length;
            if (count) count.textContent = count.dataset.fourcmsSelected + " · " + selected;
            if (submit) submit.disabled = selected === 0;
            selectAll.checked = selected === rows.length;
            selectAll.indeterminate = selected > 0 && selected < rows.length;
        };
        selectAll.addEventListener("change", () => {
            for (const checkbox of rows) {
                checkbox.checked = selectAll.checked;
            }
            updateSelection();
        });
        for (const checkbox of rows) {
            checkbox.addEventListener("change", updateSelection);
        }
        window.addEventListener("pageshow", updateSelection);
        updateSelection();
        label.hidden = false;
    }
    // CSS switches the same set of rows in place. Storage only remembers the preference.
    const layouts = document.querySelector(".fourcms-images-layout");
    if (layouts) {
        const key = "fourcms.acp.images.layout";
        const restoreLayout = () => {
            try {
                const saved = localStorage.getItem(key);
                if (saved === "list" || saved === "grid") {
                    layouts.querySelector('[value="' + saved + '"]').checked = true;
                }
            } catch {
                // Native radio controls still work when storage is unavailable.
            }
        };
        restoreLayout();
        window.addEventListener("pageshow", restoreLayout);
        layouts.addEventListener("change", event => {
            try {
                localStorage.setItem(key, event.target.value);
            } catch {
                // Keep the current page usable without persistent preferences.
            }
        });
    }
})();
