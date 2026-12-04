(() => {
    for (const form of document.querySelectorAll("[data-fourcms-bulk], [data-comments-bulk]")) {
        const selectAll = form.querySelector("[data-fourcms-select-all], [data-comments-select-all]");
        const rows = [...form.querySelectorAll('[data-fourcms-select-row], input[name="deletecomments[]"]')];
        const label = selectAll?.closest("label");
        if (!selectAll || !label || rows.length === 0) {
            continue;
        }

        const clear = form.querySelector("[data-fourcms-clear-selection]");
        let anchor = null;
        const count = form.querySelector("[data-fourcms-selected]");
        const submit = count ? form.querySelector('button[type="submit"]') : null;
        const updateSelection = () => {
            const selected = rows.filter((checkbox) => checkbox.checked).length;
            if (count) count.textContent = count.dataset.fourcmsSelected + " · " + selected;
            if (submit) submit.disabled = selected === 0;
            if (clear) clear.hidden = selected === 0;
            selectAll.checked = selected === rows.length;
            selectAll.indeterminate = selected > 0 && selected < rows.length;
        };
        selectAll.addEventListener("change", () => {
            anchor = null;
            for (const checkbox of rows) {
                checkbox.checked = selectAll.checked;
            }
            updateSelection();
        });
        clear?.addEventListener("click", () => {
            anchor = null;
            // Keep focus on an available control before the clear button disappears.
            selectAll.focus({ preventScroll: true });
            for (const checkbox of rows) checkbox.checked = false;
            updateSelection();
        });
        function selectRange(index, checked) {
            if (anchor !== null) {
                const first = Math.min(anchor, index);
                const last = Math.max(anchor, index);
                for (let position = first; position <= last; position++) {
                    rows[position].checked = checked;
                }
            } else {
                rows[index].checked = checked;
            }
            anchor = index;
        }
        for (const [index, checkbox] of rows.entries()) {
            if (clear) {
                checkbox.addEventListener("click", event => {
                    if (event.shiftKey) selectRange(index, checkbox.checked);
                    else anchor = index;
                });
                checkbox.addEventListener("keydown", event => {
                    if (event.key !== " " || !event.shiftKey || event.altKey || event.ctrlKey || event.metaKey) return;
                    // Firefox does not pass Shift through a keyboard-generated click.
                    event.preventDefault();
                    if (event.repeat) return;
                    selectRange(index, !checkbox.checked);
                    updateSelection();
                });
            }
            checkbox.addEventListener("change", updateSelection);
        }
        window.addEventListener("pageshow", () => {
            anchor = null;
            updateSelection();
            setTimeout(updateSelection, 0);
        });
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
