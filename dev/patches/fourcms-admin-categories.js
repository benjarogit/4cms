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
    const hint = container.querySelector("#category-path-hint");
    const status = container.querySelector(".fourcms-category-results");
    const trees = [...container.querySelectorAll(".fourcms-category-tree")];
    const normalize = value => value.normalize("NFKD").toLowerCase().replace(/\p{M}/gu, "").replaceAll("ß", "ss");
    // Index the rendered hierarchy once, including detached branches. Walk it
    // backwards on input so each visible child can keep its ancestors visible.
    const byItem = new Map();
    for (const item of container.querySelectorAll("li[data-category-id]")) {
        const link = item.querySelector(".fourcms-category-name");
        byItem.set(item, {
            item, link, locate: item.querySelector(".fourcms-category-locate"),
            name: normalize(link.textContent),
            parent: byItem.get(item.parentElement.closest("li[data-category-id]")),
            branch: item.querySelector(":scope > .fourcms-category-branch"),
            wasOpen: false,
        });
    }
    const entries = [...byItem.values()].reverse();
    let filtering = false;

    function matchesPath(entry, parts) {
        for (let i = parts.length - 1; i >= 0; i--) {
            if (!entry || !entry.name.includes(parts[i])) return false;
            entry = entry.parent;
        }
        return true;
    }

    function update() {
        const query = normalize(input.value.trim());
        const active = query !== "";
        const byId = /^#\d+$/.test(query);
        const parts = query.split("/").map(part => part.trim());
        const path = parts.length > 1 && parts.every(Boolean);
        const ancestors = new Set();
        let matches = 0;
        for (const entry of entries) {
            const { item, name, branch } = entry;
            // Preserve literal matches for existing names containing slashes.
            const match = active && (byId
                ? item.dataset.categoryId === query.slice(1)
                : name.includes(query) || (path && matchesPath(entry, parts)));
            entry.locate.hidden = !match;
            if (match) matches++;
            const hasChildren = ancestors.has(entry);
            if (entry.parent && (match || hasChildren)) ancestors.add(entry.parent);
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
        hint.hidden = active && matches > 0;
        status.textContent = !active ? "" : matches
            ? status.dataset.matches + " · " + matches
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
    container.addEventListener("click", event => {
        const button = event.target.closest(".fourcms-category-locate");
        if (!button || !filtering) return;
        const entry = byItem.get(button.closest("li[data-category-id]"));
        // Restore unrelated branches, then expose the requested row and its children.
        container.querySelectorAll(".fourcms-category-menu[open]").forEach(menu => { menu.open = false; });
        input.value = "";
        update();
        for (let cursor = entry; cursor; cursor = cursor.parent) {
            if (cursor.branch) cursor.branch.open = true;
        }
        entry.link.focus({preventScroll: true});
        entry.link.scrollIntoView({block: "center", inline: "nearest"});
    });
    clear.addEventListener("click", reset);
    window.addEventListener("pageshow", update);
    filter.hidden = false;
    update();
}

const categoryWorkspace = document.querySelector(".fourcms-categories");
if (categoryWorkspace) enableCategoryFilter(categoryWorkspace);
