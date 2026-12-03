(() => {
    const form = document.querySelector("[data-comments-bulk]");
    const selectAll = form?.querySelector("[data-comments-select-all]");
    const rows = [...(form?.querySelectorAll('input[name="deletecomments[]"]') ?? [])];
    if (!selectAll || rows.length === 0) {
        return;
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
    selectAll.closest("label").hidden = false;
})();
