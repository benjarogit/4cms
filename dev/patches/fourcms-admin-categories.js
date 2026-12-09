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
    const refreshPicker = enableParentPicker(parent);
    const refreshVisibility = enableCategoryVisibility(categoryForm, parent);
    const permissions = categoryForm.querySelectorAll("select[data-category-access]");
    const syncAccessColor = field => {
        field.dataset.categoryAccess = field.selectedOptions[0]?.dataset.accessKind ?? "review";
    };
    for (const field of permissions) field.addEventListener("change", () => syncAccessColor(field));
    // History traversal can restore form values after pageshow without a change event.
    window.addEventListener("pageshow", () => setTimeout(() => {
        activeParent = parent.value;
        syncPositions();
        refreshPicker?.();
        refreshVisibility?.();
        permissions.forEach(syncAccessColor);
    }, 0));
}

function enableCategoryVisibility(form, parent) {
    const preview = form.querySelector("[data-visibility-preview]");
    const categoryAccess = form.elements.namedItem("auth_viewcat");
    if (!preview || !categoryAccess) return;
    const names = JSON.parse(preview.dataset.visibilityPreview);
    const caption = preview.querySelector(".fourcms-category-permission-caption");
    const badge = preview.querySelector(".fourcms-category-visibility");
    const limited = preview.querySelector("[data-visibility-limited]");
    const parentLink = preview.querySelector("[data-visibility-parent]");
    const rootLevel = Number(preview.dataset.rootLevel);
    const saved = preview.querySelector("[data-saved-visibility]");
    let parentConfirmed = !parent.hasAttribute("aria-invalid");
    caption.textContent = preview.dataset.previewLabel;

    function update() {
        const local = categoryAccess.value;
        const selectedParent = parent.selectedOptions[0];
        const inherited = parent.value === "0" ? rootLevel : Number(selectedParent?.dataset.viewLevel);
        const valid = parentConfirmed && local !== "" && Number.isInteger(inherited) && Number.isInteger(Number(local));
        const effective = valid ? Math.max(inherited, Number(local)) : null;
        badge.textContent = names[effective] ?? preview.dataset.unknown;
        badge.classList.toggle("fourcms-category-restricted", effective !== rootLevel);
        if (saved) saved.hidden = Number(saved.dataset.savedVisibility) === effective;
        limited.hidden = !valid || inherited <= Number(local);
        const parentUrl = selectedParent?.dataset.parentEditor;
        parentLink.hidden = limited.hidden || !parentUrl;
        if (parentLink.hidden) parentLink.removeAttribute("href");
        else parentLink.href = parentUrl;
    }

    parent.addEventListener("change", () => {
        parentConfirmed = true;
        update();
    });
    categoryAccess.addEventListener("change", update);
    update();
    return update;
}

document.querySelector(".fourcms-categories")?.addEventListener("keydown", (event) => {
    const disclosure = event.target.closest(".fourcms-category-menu[open]");
    if (event.key === "Escape" && disclosure) {
        disclosure.open = false;
        disclosure.querySelector("summary").focus();
    }
});

function normalize(value) {
    return value.normalize("NFKD").toLowerCase().replace(/\p{M}/gu, "").replaceAll("ß", "ss");
}

function categoryMatcher(value) {
    const query = normalize(value.trim());
    if (/^#\d+$/.test(query)) return (_, id) => id === query.slice(1);
    const parts = query.split("/").map(part => part.trim());
    const path = parts.length > 1 && parts.every(Boolean);
    return entry => {
        // A slash can also be part of an actual category name.
        if (entry.name.includes(query)) return true;
        if (!path) return false;
        for (let i = parts.length - 1; i >= 0; i--) {
            if (!entry || !entry.name.includes(parts[i])) return false;
            entry = entry.parent;
        }
        return true;
    };
}

function enableParentPicker(select) {
    const picker = select.parentElement.querySelector(".fourcms-parent-picker");
    if (!picker) return;
    const toggle = picker.querySelector("button");
    const panel = picker.querySelector(".fourcms-parent-panel, #category-parent-panel");
    const input = panel.querySelector("input");
    const status = panel.querySelector('[role="status"]');
    const results = panel.querySelector(".fourcms-parent-results");
    const more = panel.querySelector("button");
    const entries = new Map();
    // Options arrive in tree order. Keep one reference per branch and build
    // paths only for visible choices, even in deeply nested galleries.
    function indexOptions() {
        entries.clear();
        for (const option of select.options) {
            const title = option.dataset.name ?? option.textContent;
            entries.set(option.value, {
                id: option.value, title, name: normalize(title),
                parent: entries.get(option.dataset.parent),
            });
        }
    }
    function path(entry) {
        const titles = [];
        for (let item = entry; item && item.id !== "0"; item = item.parent) titles.push(item.title);
        return titles.length ? titles.reverse().join(" › ") + " · #" + entry.id : entry.title;
    }
    function current() {
        const entry = entries.get(select.value);
        toggle.textContent = entry ? path(entry) : "";
    }

    let matches = [];
    function appendPage() {
        const start = results.childElementCount;
        for (const entry of matches.slice(start, start + 30)) {
            const button = document.createElement("button");
            button.type = "button";
            button.dataset.id = entry.id;
            button.textContent = path(entry);
            if (entry.id === select.value) button.setAttribute("aria-current", "true");
            results.append(button);
        }
        more.hidden = results.childElementCount >= matches.length;
    }
    function search() {
        const match = categoryMatcher(input.value);
        matches = [...entries.values()].filter(entry => match(entry, entry.id));
        results.replaceChildren();
        appendPage();
        results.scrollTop = 0;
        status.textContent = matches.length ? status.dataset.count + " · " + matches.length : status.dataset.empty;
    }
    function expand(open) {
        toggle.setAttribute("aria-expanded", String(open));
        panel.hidden = !open;
        if (open) {
            input.value = "";
            search();
            input.focus();
        } else {
            toggle.focus();
        }
    }
    toggle.addEventListener("click", () => expand(panel.hidden));
    input.addEventListener("input", search);
    picker.addEventListener("keydown", event => {
        if (event.isComposing || panel.hidden) return;
        if (event.key === "Escape") {
            event.preventDefault();
            expand(false);
        } else if (event.target === input && event.key === "Enter") {
            event.preventDefault();
            results.firstElementChild?.focus();
        }
    });
    more.addEventListener("click", () => {
        const start = results.childElementCount;
        appendPage();
        results.children[start].focus();
    });
    results.addEventListener("click", event => {
        const choice = event.target.closest("button[data-id]");
        if (!choice) return;
        if (select.value !== choice.dataset.id || select.hasAttribute("aria-invalid")) {
            select.value = choice.dataset.id;
            select.dispatchEvent(new Event("change", {bubbles: true}));
        }
        expand(false);
    });
    indexOptions();
    current();
    select.addEventListener("change", current);

    const label = select.labels[0];
    label.id = toggle.id.replace(/-toggle$/, "-label");
    label.htmlFor = toggle.id;
    toggle.setAttribute("aria-labelledby", label.id + " " + toggle.id);
    select.hidden = true;
    picker.hidden = false;
    return ({ reset = false } = {}) => {
        indexOptions();
        current();
        if (reset) {
            toggle.setAttribute("aria-expanded", "false");
            panel.hidden = true;
        } else if (!panel.hidden) search();
    };
}

// Put the disclosure first in keyboard order. Without scripts the native
// summary follows the row and still opens the same list.
function enableBranch(item, branch, onChange) {
    const summary = branch.querySelector("summary");
    const button = document.createElement("button");
    button.type = "button";
    button.className = "fourcms-branch-toggle";
    // Use the same stroked 20px icon language as the status glyphs instead of a
    // CSS border triangle, so the disclosure reads as one control among peers.
    button.innerHTML = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m8 5 5 5-5 5"/></svg>';
    branch.id = item.id + "-branch";
    button.setAttribute("aria-controls", branch.id);
    const label = summary.dataset.branchLabel;
    const expanded = () => button.setAttribute("aria-expanded", String(branch.open));
    button.addEventListener("click", () => {
        branch.open = !branch.open;
        expanded();
        onChange();
    });
    branch.addEventListener("toggle", expanded);
    const rail = item.querySelector(":scope > .fourcms-category-row > .fourcms-category-leading");
    rail.prepend(button);
    summary.hidden = true;
    return () => {
        button.hidden = branch.hidden;
        const visible = branch.querySelectorAll(":scope > ul > li:not([hidden])").length;
        button.title = label + " (" + visible + ")";
        button.setAttribute("aria-label", button.title);
        expanded();
    };
}

function enableCategoryFilter(container) {
    const filter = container.querySelector(".fourcms-category-filter");
    if (!filter) return;

    const input = filter.querySelector("input");
    const clear = filter.querySelector("button");
    const scope = filter.querySelector("select");
    const hint = container.querySelector("#category-path-hint");
    const status = container.querySelector(".fourcms-category-results");
    const trees = [...container.querySelectorAll(".fourcms-category-tree")];
    // Index the rendered hierarchy once, including detached branches. Walk it
    // backwards on input so each visible child can keep its ancestors visible.
    const byItem = new Map();
    for (const item of container.querySelectorAll("li[data-category-id]")) {
        const link = item.querySelector(".fourcms-category-name");
        const branch = item.querySelector(":scope > .fourcms-category-branch");
        byItem.set(item, {
            states: item.dataset.categoryStates.split(" "),
            item, link, locate: item.querySelector(".fourcms-category-locate"),
            name: normalize(link.textContent),
            parent: byItem.get(item.parentElement.closest("li[data-category-id]")),
            branch, refresh: branch && enableBranch(item, branch, rememberBranches),
            wasOpen: false,
        });
    }
    const entries = [...byItem.values()].reverse();
    const branches = entries.filter(entry => entry.branch);
    const storageKey = "fourcms.category.expansion:" + location.pathname;
    let filtering = false;

    function rememberBranches() {
        if (filtering) return;
        try {
            const open = branches.filter(({branch}) => branch.open).map(({item}) => item.dataset.categoryId);
            sessionStorage.setItem(storageKey, JSON.stringify(open));
        } catch {
            // The current tree remains usable with browser storage disabled.
        }
    }

    if (!container.hasAttribute("data-category-outline-override")) {
        try {
            const saved = JSON.parse(sessionStorage.getItem(storageKey));
            if (Array.isArray(saved) && saved.every(id => typeof id === "string" && /^[1-9]\d*$/.test(id))) {
                const open = new Set(saved);
                const directTarget = byItem.get(document.getElementById("category-" + container.dataset.categoryOutlineTarget));
                for (let entry = directTarget; entry; entry = entry.parent) {
                    open.add(entry.item.dataset.categoryId);
                }
                for (const {item, branch} of branches) {
                    branch.open = open.has(item.dataset.categoryId);
                }
            }
        } catch {
            // Preserve the server-rendered branches when there is no usable state.
        }
    }

    const outlineControls = container.querySelector(".fourcms-category-expand");
    outlineControls?.addEventListener("click", event => {
        const action = event.target.closest("[data-category-expand]");
        if (!action || filtering || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const open = action.dataset.categoryExpand === "open";
        for (const {branch, refresh} of branches) {
            branch.open = open;
            refresh();
        }
        rememberBranches();
        status.textContent = open ? outlineControls.dataset.opened : outlineControls.dataset.closed;
    });

    for (const option of scope.options) {
        const count = option.value ? entries.filter(entry => entry.states.includes(option.value)).length : entries.length;
        option.textContent += " (" + count + ")";
    }
    function update() {
        const active = input.value.trim() !== "" || scope.value !== "";
        const matchesQuery = categoryMatcher(input.value);
        const ancestors = new Set();
        let matches = 0;
        for (const entry of entries) {
            const { item, branch } = entry;
            const match = active && (!scope.value || entry.states.includes(scope.value))
                && matchesQuery(entry, item.dataset.categoryId);
            entry.locate.hidden = !match;
            if (match) matches++;
            const hasChildren = ancestors.has(entry);
            if (entry.parent && (match || hasChildren)) ancestors.add(entry.parent);
            if (branch) {
                if (active && !filtering) entry.wasOpen = branch.open;
                branch.hidden = active && !hasChildren;
                if (active) branch.open = hasChildren;
                else if (filtering) branch.open = entry.wasOpen;
                entry.refresh();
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
        scope.value = "";
        input.value = "";
        update();
        input.focus();
    }
    input.addEventListener("input", update);
    scope.addEventListener("change", update);
    filter.addEventListener("keydown", event => {
        if (event.key === "Escape" && filtering && !event.isComposing) {
            event.preventDefault();
            reset();
        }
    });
    function reveal(entry) {
        // Restore unrelated branches, then expose the requested row and its children.
        container.querySelectorAll(".fourcms-category-menu[open]").forEach(menu => { menu.open = false; });
        scope.value = "";
        input.value = "";
        update();
        for (let cursor = entry; cursor; cursor = cursor.parent) {
            if (cursor.branch) cursor.branch.open = true;
        }
        rememberBranches();
    }
    container.addEventListener("click", event => {
        const result = event.target.closest("[data-category-result-locate]");
        if (result && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            const entry = byItem.get(document.getElementById(result.hash.slice(1)));
            if (entry) {
                event.preventDefault();
                reveal(entry);
                location.hash = result.hash;
                entry.item.focus({ preventScroll: true });
                entry.item.scrollIntoView({ block: "start", inline: "nearest" });
            }
            return;
        }
        const button = event.target.closest(".fourcms-category-locate");
        if (!button || !filtering) return;
        const entry = byItem.get(button.closest("li[data-category-id]"));
        reveal(entry);
        entry.link.focus({preventScroll: true});
        entry.link.scrollIntoView({block: "center", inline: "nearest"});
    });
    clear.addEventListener("click", reset);
    window.addEventListener("pageshow", () => setTimeout(update, 0));
    filter.hidden = false;
    update();
    const placementResult = container.querySelector("[data-category-placement-result]");
    if (placementResult && location.hash === "#" + placementResult.id) {
        placementResult.focus({ preventScroll: true });
        placementResult.scrollIntoView({ block: "start", inline: "nearest" });
        const url = new URL(location.href);
        if (url.searchParams.has("receipt")) {
            url.searchParams.delete("receipt");
            try {
                history.replaceState(history.state, "", url);
            } catch {
                // The server also redirects a used receipt to the clean tree URL.
            }
        }
    }
}

const categoryWorkspace = document.querySelector(".fourcms-categories");
if (categoryWorkspace) enableCategoryFilter(categoryWorkspace);

function enableCategoryGalleryCopy(container) {
    const status = container.querySelector("[data-gallery-copied]");
    if (!status) return;
    const buttons = container.querySelectorAll("[data-copy-category-gallery]");
    let timer;
    const announce = message => {
        if (typeof window.fourcmsSnackbar === "function") {
            status.textContent = "";
            window.fourcmsSnackbar(message, "info");
            return;
        }
        status.textContent = message;
        timer = setTimeout(() => { status.textContent = ""; }, 3000);
    };
    for (const button of buttons) {
        button.hidden = false;
        button.addEventListener("click", async () => {
            if (button.hasAttribute("aria-disabled")) return;
            const actions = button.parentElement;
            const gallery = new URL(actions.querySelector("[data-category-gallery-link]").href);
            // Share the album and locale without forwarding a URL-based session.
            const link = new URL(gallery.pathname, gallery.origin);
            for (const key of ["cat_id", "l"]) {
                if (gallery.searchParams.has(key)) link.searchParams.set(key, gallery.searchParams.get(key));
            }
            const fallback = actions.querySelector("[data-copy-category-fallback]");
            for (const action of buttons) action.setAttribute("aria-disabled", "true");
            clearTimeout(timer);
            status.textContent = "";
            try {
                await navigator.clipboard.writeText(link.href);
                fallback.hidden = true;
                announce(status.dataset.galleryCopied);
            } catch {
                const field = fallback.querySelector("input");
                field.value = link.href;
                fallback.hidden = false;
                if (document.activeElement === button) {
                    field.focus();
                    field.select();
                }
            } finally {
                for (const action of buttons) action.removeAttribute("aria-disabled");
            }
        });
    }
}

// Dragging and choosing a position both prepare the same server-validated
// move. Keep the tree unchanged until the editor confirms and the write succeeds.
function enableCategoryOrdering(container) {
    const dialog = container.querySelector(".fourcms-sort-dialog");
    const lists = container.querySelectorAll("[data-order-revision]");
    if (!dialog?.showModal || !lists.length) return;
    const hint = container.querySelector(".fourcms-sort-hint");
    const form = dialog.querySelector("form");
    const parent = form.elements.namedItem("destination_parent");
    const refreshPicker = enableParentPicker(parent);
    const position = form.elements.namedItem("position");
    const save = form.querySelector('[type="submit"]');
    const preview = form.querySelector("[data-move-preview]");
    const placement = form.querySelector("[data-move-placement]");
    const filteredScope = form.querySelector("[data-move-filtered]");
    const moveError = form.querySelector("[data-move-error]");
    const access = form.querySelector("[data-move-access]");
    const oldView = form.querySelector("[data-move-view-before]");
    const newView = form.querySelector("[data-move-view-after]");
    const childAccess = form.querySelector("[data-move-access-children]");
    const viewLevels = JSON.parse(dialog.dataset.viewLevels);
    const publicLevel = Number(dialog.dataset.publicViewLevel);
    const items = [...container.querySelectorAll("[data-target-revision]")];
    const parents = new Map(items.map(item => [item.dataset.categoryId, item]));
    const root = lists[0];
    const parentOf = item => item.parentElement.parentElement.closest("[data-category-id]");
    const name = item => item.querySelector(".fourcms-category-name").textContent;
    const identity = item => name(item) + " (#" + item.dataset.categoryId + ")";
    const path = item => {
        const names = [];
        for (let ancestor = item; ancestor; ancestor = parentOf(ancestor)) names.unshift(name(ancestor));
        return names.length ? names.join(" / ") : dialog.dataset.root;
    };
    const childrenOf = item => item
        ? Array.from(item.querySelector(":scope > details.fourcms-category-branch > ul")?.children ?? [])
        : [...root.children];
    const branchSize = item => childrenOf(item).reduce((total, child) => total + 1 + branchSize(child), 0);
    let dragged = null;
    let marker = null;
    let active = null;
    let originalParent = "0";
    let original = 0;

    function clearMarker() {
        marker?.removeAttribute("data-insert");
        marker = null;
    }
    function finishDrag() {
        clearMarker();
        dragged?.removeAttribute("data-dragging");
        dragged = null;
    }
    function updatePlacement(others) {
        const index = Number(position.value) - 1;
        const unchanged = parent.value === originalParent && index + 1 === original;
        const summary = dialog.dataset.positionSummary.replace(/%([12])\$d/g,
            (_, slot) => String(slot === "1" ? index + 1 : others.length + 1));
        const previous = others[index - 1];
        const next = others[index];
        placement.textContent = [
            summary,
            previous ? dialog.dataset.after + " " + identity(previous) : "",
            next ? dialog.dataset.before + " " + identity(next) : "",
            unchanged ? dialog.dataset.positionUnchanged : "",
        ].filter(Boolean).join(" · ");
        save.disabled = unchanged;
    }
    function showViewLevel(element, level) {
        element.textContent = viewLevels[level] ?? dialog.dataset.unknownViewLevel;
        element.classList.toggle("fourcms-category-restricted", level !== publicLevel);
    }
    function choosePosition(proposed) {
        const target = parents.get(parent.value);
        const others = childrenOf(target).filter(row => row !== active);
        preview.textContent = path(target) + " / " + name(active);
        access.hidden = parent.value === originalParent;
        if (!access.hidden) {
            const destinationLevel = target ? Number(target.dataset.viewLevel) : publicLevel;
            showViewLevel(oldView, Number(active.dataset.viewLevel));
            showViewLevel(newView, Math.max(destinationLevel, Number(active.dataset.viewRule)));
            childAccess.hidden = !childrenOf(active).length;
        }
        form.elements.namedItem("target_revision").value = target?.dataset.targetRevision ?? dialog.dataset.rootRevision;
        position.replaceChildren(new Option("1 · " + dialog.dataset.start, "1"));
        others.forEach((row, index) => {
            const number = index + 2;
            position.add(new Option(number + " · " + dialog.dataset.after + " " + identity(row), String(number)));
        });
        position.value = String(proposed ?? (parent.value === originalParent ? original : others.length + 1));
        updatePlacement(others);
    }
    function choose(item, {target = parentOf(item), proposed, opener = item.querySelector(".fourcms-sort-handle"), retry = false} = {}) {
        active = item;
        const list = item.parentElement;
        const current = parentOf(item);
        originalParent = current?.dataset.categoryId ?? "0";
        original = [...list.children].indexOf(item) + 1;
        dialog.querySelector("h2").textContent = dialog.dataset.move + " · " + identity(item);
        dialog.querySelector("[data-current-parent]").textContent = path(current);
        const branch = dialog.querySelector("[data-move-branch]");
        const branchCount = branchSize(item);
        branch.hidden = branchCount === 0;
        if (branch.dataset.text === undefined) branch.dataset.text = branch.textContent;
        if (branchCount) {
            const count = (dialog.dataset.branchCount || "%d").replace("%d", String(branchCount));
            branch.textContent = branch.dataset.text + " · " + count;
        }
        const filtered = container.classList.contains("fourcms-category-filtering");
        filteredScope.hidden = !filtered;
        if (filtered) {
            position.setAttribute("aria-describedby", filteredScope.id);
        } else {
            position.removeAttribute("aria-describedby");
        }
        form.elements.namedItem("cat_id").value = item.dataset.categoryId;
        form.elements.namedItem("order_revision").value = list.dataset.orderRevision;
        form.elements.namedItem("source_parent_revision").value = current?.dataset.targetRevision ?? dialog.dataset.rootRevision;
        form.elements.namedItem("source_view_rule").value = item.dataset.viewRule;
        parent.replaceChildren(new Option(dialog.dataset.root, "0"));
        items.forEach(option => {
            if (!item.contains(option)) {
                const id = option.dataset.categoryId;
                const title = name(option);
                const choice = new Option(refreshPicker ? title : path(option) + " (#" + id + ")", id);
                choice.dataset.name = title;
                choice.dataset.parent = parentOf(option)?.dataset.categoryId ?? "0";
                parent.add(choice);
            }
        });
        parent.value = target?.dataset.categoryId ?? "0";
        refreshPicker?.({ reset: true });
        choosePosition(proposed);
        if (moveError) moveError.hidden = !retry;
        opener.focus({ preventScroll: true });
        dialog.showModal();
        if (retry) moveError?.focus();
    }
    for (const list of lists) {
        for (const item of list.children) {
            const row = item.querySelector(".fourcms-category-row");
            const menuMove = row.querySelector("[data-move-category]");
            menuMove.hidden = false;
            menuMove.addEventListener("click", () => {
                const menu = menuMove.closest("details");
                menu.open = false;
                choose(item, {opener: menu.querySelector("summary")});
            });
            const grip = document.createElement("button");
            grip.type = "button";
            grip.className = "btn fourcms-sort-handle";
            grip.draggable = true;
            grip.title = dialog.dataset.dragHandle + " · " + identity(item);
            grip.setAttribute("aria-label", grip.title);
            grip.setAttribute("aria-haspopup", "dialog");
            grip.setAttribute("aria-describedby", "fourcms-sort-note");
            grip.innerHTML = '<svg width="20" height="24" viewBox="0 0 20 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M7 6h0m6 0h0M7 12h0m6 0h0M7 18h0m6 0h0"/></svg>';
            grip.addEventListener("click", () => choose(item));
            // Match the visible "drag the handle" instruction: only the grip
            // starts a native drag. Keep the row itself and its links selectable.
            row.draggable = false;
            for (const link of row.querySelectorAll("a")) link.draggable = false;
            row.addEventListener("dragstart", event => {
                if (event.target.closest(".fourcms-sort-handle") !== grip) {
                    event.preventDefault();
                    return;
                }
                if (dragged) finishDrag();
                if (container.classList.contains("fourcms-category-filtering")) {
                    event.preventDefault();
                    return;
                }
                dragged = item;
                item.dataset.dragging = "";
                event.dataTransfer.effectAllowed = "move";
                event.dataTransfer.setData("application/x-fourcms-category", item.dataset.categoryId);
            });
            row.addEventListener("dragend", finishDrag);
            // The handle sits with the trailing controls like WoltLab's sortable
            // list, so the left edge stays free for the hierarchy and the
            // disclosure. The menu keeps the far-right position.
            const side = row.querySelector(":scope > .fourcms-category-side");
            const menu = side?.querySelector(":scope > .fourcms-category-menu");
            if (side) side.insertBefore(grip, menu ?? null);
            else row.insertBefore(grip, row.querySelector(".fourcms-category-info"));
        }
    }
    function destination(event) {
        const row = event.target.closest(".fourcms-category-row");
        const item = row?.parentElement;
        if (container.classList.contains("fourcms-category-filtering") || !dragged
            || !item?.dataset.targetRevision || dragged.contains(item)) return null;
        const box = row.getBoundingClientRect();
        const fraction = (event.clientY - box.top) / box.height;
        if (fraction >= .25 && fraction <= .75) return { item, placement: "inside" };
        return { item, placement: fraction > .75 ? "after" : "before" };
    }
    container.addEventListener("dragover", event => {
        const target = destination(event);
        if (!target) return clearMarker();
        event.preventDefault();
        event.dataTransfer.dropEffect = "move";
        if (marker !== target.item) clearMarker();
        marker = target.item;
        marker.dataset.insert = target.placement;
    });
    container.addEventListener("dragleave", event => {
        if (!container.contains(event.relatedTarget)) clearMarker();
    });
    container.addEventListener("drop", event => {
        const target = destination(event);
        const item = dragged;
        finishDrag();
        if (!target) return;
        event.preventDefault();
        if (target.placement === "inside") {
            const last = childrenOf(target.item).filter(other => other !== item).length + 1;
            choose(item, {target: target.item, proposed: last});
            return;
        }
        const targetParent = parentOf(target.item);
        const others = childrenOf(targetParent).filter(other => other !== item);
        const proposed = others.indexOf(target.item) + (target.placement === "after" ? 2 : 1);
        choose(item, {target: targetParent, proposed});
    });
    parent.addEventListener("change", () => choosePosition());
    position.addEventListener("change", () => {
        updatePlacement(childrenOf(parents.get(parent.value)).filter(row => row !== active));
    });
    form.querySelector("[data-cancel-move]").addEventListener("click", () => dialog.close());
    hint.hidden = false;
    const note = container.querySelector(".fourcms-sort-note");
    if (note) note.hidden = false;
    const retryItem = parents.get(dialog.dataset.moveRetry);
    if (retryItem) {
        const target = dialog.dataset.moveRetryParent === "0" ? null : parents.get(dialog.dataset.moveRetryParent);
        const proposed = Number(dialog.dataset.moveRetryPosition);
        const valid = target !== undefined && !retryItem.contains(target) && proposed >= 1
            && proposed <= childrenOf(target).filter(item => item !== retryItem).length + 1;
        if (!valid) moveError.querySelector("span").hidden = false;
        choose(retryItem, valid ? { target, proposed, retry: true } : { retry: true });
        container.querySelector("[data-move-error-fallback]").hidden = true;
    }
}

if (categoryWorkspace) {
    enableCategoryOrdering(categoryWorkspace);
    enableCategoryGalleryCopy(categoryWorkspace);
}
