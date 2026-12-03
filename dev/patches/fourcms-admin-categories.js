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

function enableCategoryFilter(container) {
    const filter = container.querySelector(".fourcms-category-filter");
    if (!filter) return;

    const input = filter.querySelector("input");
    const clear = filter.querySelector("button");
    const status = container.querySelector(".fourcms-category-results");
    const trees = [...container.querySelectorAll(".fourcms-category-tree")];
    const normalize = value => value.normalize("NFKD").toLowerCase().replace(/\p{M}/gu, "").replaceAll("ß", "ss");
    // Children are processed first so a matching leaf keeps its complete path visible.
    const entries = [...container.querySelectorAll("li[data-category-id]")].reverse().map(item => ({
        item,
        name: normalize(item.querySelector(".fourcms-category-name").textContent),
        branch: item.querySelector(":scope > .fourcms-category-branch"),
        wasOpen: false,
    }));
    let filtering = false;

    function update() {
        const query = normalize(input.value.trim());
        const active = query !== "";
        const byId = /^#\d+$/.test(query);
        let matches = 0;
        for (const entry of entries) {
            const { item, name, branch } = entry;
            const match = active && (byId
                ? item.dataset.categoryId === query.slice(1)
                : name.includes(query));
            if (match) matches++;
            const hasChildren = branch && [...branch.querySelectorAll(":scope > ul > li")].some(child => !child.hidden);
            if (branch) {
                if (active && !filtering) entry.wasOpen = branch.open;
                branch.hidden = active && !hasChildren;
                if (active) branch.open = hasChildren;
                else if (filtering) branch.open = entry.wasOpen;
            }
            item.hidden = active && !match && !hasChildren;
            item.classList.toggle("fourcms-category-match", match);
        }
        for (const tree of trees) {
            tree.hidden = active && ![...tree.children].some(item => !item.hidden);
            const heading = tree.previousElementSibling;
            if (heading?.matches(".fourcms-category-unlinked")) heading.hidden = tree.hidden;
        }
        filtering = active;
        container.classList.toggle("fourcms-category-filtering", active);
        clear.hidden = !active;
        status.textContent = !active ? "" : matches
            ? status.dataset.matches + " · " + matches + ". " + status.dataset.hint
            : status.dataset.empty;
    }

    function reset() {
        input.value = "";
        update();
        input.focus();
    }
    input.addEventListener("input", update);
    input.addEventListener("keydown", event => {
        if (event.key === "Escape" && filtering) {
            event.preventDefault();
            reset();
        }
    });
    clear.addEventListener("click", reset);
    window.addEventListener("pageshow", update);
    filter.hidden = false;
    update();
}

const categoryWorkspace = document.querySelector(".fourcms-categories");
if (categoryWorkspace) enableCategoryFilter(categoryWorkspace);
