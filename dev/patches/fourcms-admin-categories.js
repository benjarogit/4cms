const categoryForm = document.querySelector(".fourcms-category-form");

if (categoryForm) {
    const parent = categoryForm.elements.namedItem("cat_parent_id");
    const position = categoryForm.elements.namedItem("cat_position");
    const groups = position.querySelectorAll("optgroup[data-category-parent]");
    const keep = position.querySelector('option[value="keep"]');
    const rememberedPositions = new Map();
    let activeParent = parent.value;

    function syncPositions() {
        const selected = position.selectedOptions[0];
        for (const group of groups) {
            group.hidden = group.disabled = group.dataset.categoryParent !== parent.value;
        }
        if (keep) {
            keep.hidden = keep.disabled = categoryForm.dataset.categoryOriginalParent !== parent.value;
        }
        if (!selected || selected.disabled || selected.closest("optgroup")?.disabled) {
            position.value = "last";
        }
    }

    parent.addEventListener("change", () => {
        rememberedPositions.set(activeParent, position.value);
        activeParent = parent.value;
        position.value = rememberedPositions.get(activeParent) ?? "last";
        syncPositions();
    });
    syncPositions();
}

document.querySelector(".fourcms-categories")?.addEventListener("keydown", (event) => {
    const disclosure = event.target.closest(".fourcms-category-menu[open]");
    if (event.key === "Escape" && disclosure) {
        disclosure.open = false;
        disclosure.querySelector("summary").focus();
    }
});
