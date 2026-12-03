(() => {
    for (const form of document.querySelectorAll("[data-fourcms-bulk], [data-comments-bulk]")) {
        const selectAll = form.querySelector("[data-fourcms-select-all], [data-comments-select-all]");
        const rows = [...form.querySelectorAll('[data-fourcms-select-row], input[name="deletecomments[]"]')];
        const label = selectAll?.closest("label");
        if (!selectAll || !label || rows.length === 0) {
            continue;
        }

        const updateSelection = () => {
            const selected = rows.filter((checkbox) => checkbox.checked).length;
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
})();
