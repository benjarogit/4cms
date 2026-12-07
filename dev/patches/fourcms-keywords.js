(() => {
    const separators = /[,\r\n]/;
    const parse = value => value.split(separators).map(tag => tag.trim()).filter(Boolean);
    const language = document.documentElement.lang.split("-")[0];
    const suggestionRoute = document.querySelector('meta[name="fourcms-tag-suggestions"]')?.content;
    const copy = {
        de: {
            help: "Enter oder Komma übernimmt einen Tag. Leerzeichen bleibt im Tag. Zum Ändern antippen, zum Entfernen das × wählen.",
            prompt: "Tag eingeben",
            edit: "Tag bearbeiten",
            remove: tag => `Stichwort „${tag}“ entfernen`,
            added: tag => `„${tag}“ hinzugefügt.`,
            batch: count => `${count} Tags übernommen.`,
            changed: tag => `Tag zu „${tag}“ geändert.`,
            removed: tag => `„${tag}“ entfernt.`,
            editing: tag => `„${tag}“ bearbeiten. Enter übernimmt, Escape bricht ab.`,
            duplicate: list => list.length === 1 ? `„${list[0]}“ ist bereits in der Liste.`
                : `${list.join("“, „")} sind bereits in der Liste.`,
            suggestions: "Tag-Vorschläge",
            dismiss: "Meldung schließen",
        },
        es: {
            help: "Confirma con Intro o coma. El espacio permanece en la etiqueta. Toca para editar y usa × para quitar.",
            prompt: "Añadir etiqueta",
            edit: "Editar etiqueta",
            remove: tag => `Quitar la etiqueta «${tag}»`,
            added: tag => `Se añadió «${tag}».`,
            batch: count => `Se guardaron ${count} etiquetas.`,
            changed: tag => `Se cambió la etiqueta a «${tag}».`,
            removed: tag => `Se eliminó «${tag}».`,
            editing: tag => `Editando «${tag}». Intro confirma, Escape cancela.`,
            duplicate: list => list.length === 1 ? `«${list[0]}» ya está en la lista.`
                : `${list.join("», «")} ya están en la lista.`,
            suggestions: "Sugerencias de etiquetas",
            dismiss: "Cerrar aviso",
        },
    }[language] ?? {
        help: "Add tags with Enter or a comma. A space stays inside the tag. Tap to edit and use × to remove.",
        prompt: "Add tag",
        edit: "Edit tag",
        remove: tag => `Remove tag “${tag}”`,
        added: tag => `Added “${tag}”.`,
        batch: count => `Applied ${count} tags.`,
        changed: tag => `Changed tag to “${tag}”.`,
        removed: tag => `Removed “${tag}”.`,
        editing: tag => `Editing “${tag}”. Enter applies, Escape cancels.`,
        duplicate: list => list.length === 1 ? `“${list[0]}” is already in the list.`
            : `${list.join("”, “")} are already in the list.`,
        suggestions: "Tag suggestions",
        dismiss: "Dismiss message",
    };

    let snackbarRegion = null;
    let snackbarTimer = 0;
    let snackbarClose = null;

    function dismissSnackbar() {
        clearTimeout(snackbarTimer);
        snackbarTimer = 0;
        snackbarClose?.remove();
        snackbarClose = null;
        if (snackbarRegion) {
            snackbarRegion.textContent = "";
            snackbarRegion.hidden = true;
        }
    }

    function notify(message, tone = "success") {
        if (typeof message !== "string" || message === "") return;
        if (!snackbarRegion) {
            snackbarRegion = document.createElement("div");
            snackbarRegion.className = "fourcms-keywords-snackbar";
            snackbarRegion.setAttribute("role", "status");
            snackbarRegion.setAttribute("aria-live", "polite");
            snackbarRegion.setAttribute("aria-atomic", "true");
            snackbarRegion.hidden = true;
            document.body.append(snackbarRegion);
        }
        clearTimeout(snackbarTimer);
        snackbarClose?.remove();
        snackbarRegion.textContent = message;
        snackbarRegion.dataset.tone = tone;
        snackbarRegion.hidden = false;
        const close = document.createElement("button");
        close.type = "button";
        close.className = "fourcms-keywords-snackbar-close";
        close.setAttribute("aria-label", copy.dismiss);
        close.textContent = "×";
        close.addEventListener("click", dismissSnackbar);
        snackbarRegion.append(close);
        snackbarClose = close;
        const pause = () => clearTimeout(snackbarTimer);
        const resume = () => {
            clearTimeout(snackbarTimer);
            snackbarTimer = setTimeout(dismissSnackbar, 6000);
        };
        snackbarRegion.onmouseenter = pause;
        snackbarRegion.onmouseleave = resume;
        snackbarRegion.onfocusin = pause;
        snackbarRegion.onfocusout = resume;
        snackbarRegion.onkeydown = event => {
            if (event.key === "Escape") {
                event.preventDefault();
                dismissSnackbar();
            }
        };
        snackbarTimer = setTimeout(dismissSnackbar, 6000);
    }

    // Other suite scripts can reuse the same transient feedback.
    window.fourcmsSnackbar = window.fourcmsSnackbar || notify;


    function enhanceSuggestions(entry, selectedTags, choose) {
        if (!suggestionRoute) return null;

        const list = document.createElement("ul");
        list.className = "fourcms-keywords-suggestions";
        list.id = `${entry.id}-suggestions`;
        list.hidden = true;
        list.setAttribute("role", "listbox");
        list.setAttribute("aria-label", copy.suggestions);
        entry.setAttribute("role", "combobox");
        entry.setAttribute("aria-autocomplete", "list");
        entry.setAttribute("aria-controls", list.id);
        entry.setAttribute("aria-expanded", "false");

        let timer;
        let request;
        let active = -1;

        function close() {
            clearTimeout(timer);
            request?.abort();
            request = null;
            active = -1;
            list.hidden = true;
            list.replaceChildren();
            entry.setAttribute("aria-expanded", "false");
            entry.removeAttribute("aria-activedescendant");
        }

        function selection(option) {
            choose(option.textContent);
            entry.focus();
        }

        const stopwords = new Set(({
            de: "der die das und oder aber mit ohne fuer für von vom zum zur im in am an auf aus bei nach vor ueber über unter zwischen durch gegen ist sind war wird werden ein eine einer eines einem einen dem den des als auch nicht nur noch schon sehr mehr wie wenn dann dort hier diese dieser dieses alle allen allem",
            en: "the and or but with without for from of to in on at by as is are was were be been being this that these those an a it its into over under between through against not only still very more most such when then there here which who whom whose",
            es: "el la los las un una unos unas y o pero con sin para por de del al en a sobre entre hasta desde como es son era fue ser esta estan están este esta estos estas ese esa esos esas que quien cuando entonces alli allí aqui aquí tambien también muy mas más",
        }[language] ?? "").split(/\s+/).filter(Boolean));

        const splitter = (() => {
            try {
                return new Intl.Segmenter(language, { granularity: "word" });
            } catch {
                return null;
            }
        })();

        function wordsOf(text) {
            if (typeof text !== "string" || text.trim() === "") return [];
            return splitter
                ? [...splitter.segment(text)].filter(part => part.isWordLike).map(part => part.segment)
                : (text.match(/[\p{L}\p{N}]+/gu) ?? []);
        }

        function contentTexts() {
            const form = entry.form;
            const texts = [];
            for (const selector of ['[name="image_name"]', '[name="cat_id"]', '[name="image_description"]']) {
                const field = form?.querySelector(selector);
                if (!field) continue;
                if (field.selectedOptions) {
                    const selected = field.selectedOptions[0]?.textContent;
                    if (selected) texts.push(selected);
                } else if (field.value) {
                    texts.push(field.value);
                }
            }
            return texts;
        }

        function compose(prefix, tags) {
            const folded = prefix.toLocaleLowerCase();
            const phrase = /\s/.test(folded);
            const existing = new Set(selectedTags().map(tag => tag.toLocaleLowerCase()));
            const seen = new Set();
            const matches = [];
            // Latin words need three characters; CJK terms are meaningful at two.
            const usable = word => [...word].length >= (/[A-Za-z]/.test(word) ? 3 : 2);
            const eligible = word => usable(word) && !stopwords.has(word.toLocaleLowerCase());
            const add = word => {
                const key = word.toLocaleLowerCase();
                if (seen.has(key) || existing.has(key) || !eligible(word) || !key.startsWith(folded)) return;
                seen.add(key);
                matches.push(word);
            };
            const addWhole = word => {
                const key = word.toLocaleLowerCase();
                if (seen.has(key) || existing.has(key)) return;
                seen.add(key);
                matches.push(word);
            };
            if (phrase) {
                // The endpoint already matched the phrase at a word boundary.
                for (const tag of tags) addWhole(tag);
            } else {
                // Tag words first so the canonical casing wins over media text.
                for (const tag of tags) {
                    const hits = wordsOf(tag).filter(word => word.toLocaleLowerCase().startsWith(folded));
                    const usableHits = hits.filter(eligible);
                    // A synonym resolves to a main name that shares no word with the typed
                    // alias; offer that name as a whole instead of dropping it.
                    if (usableHits.length === 0) addWhole(tag);
                    for (const word of usableHits) add(word);
                }
                for (const text of contentTexts()) for (const word of wordsOf(text)) add(word);
            }
            return matches.slice(0, 8);
        }

        function render(matches) {
            for (const [index, tag] of matches.entries()) {
                const option = document.createElement("li");
                option.id = `${list.id}-${index}`;
                option.setAttribute("role", "option");
                option.setAttribute("aria-selected", "false");
                option.textContent = tag;
                option.addEventListener("pointerdown", event => {
                    if (event.button === 0) event.preventDefault();
                });
                option.addEventListener("click", () => selection(option));
                list.append(option);
            }
            if (matches.length) {
                list.hidden = false;
                entry.setAttribute("aria-expanded", "true");
            }
        }

        async function load(prefix) {
            const controller = new AbortController();
            request = controller;
            const folded = prefix.toLowerCase();
            const existing = new Set(selectedTags());
            const url = new URL(suggestionRoute, document.baseURI);
            url.searchParams.set("action", "tagsuggestions");
            url.searchParams.set("q", prefix);
            // Bound the request URL even for existing entries with many long tags.
            for (const tag of existing) {
                const encoded = new URLSearchParams({ "exclude[]": tag });
                if (!tag.toLowerCase().startsWith(folded) || url.href.length + encoded.toString().length > 1600) continue;
                url.searchParams.append("exclude[]", tag);
            }
            try {
                const response = await fetch(url, { signal: controller.signal, credentials: "same-origin" });
                if (!response.ok) return;
                const matches = await response.json();
                if (request !== controller || entry !== document.activeElement || prefix !== entry.value.trim()) return;
                if (Array.isArray(matches)) {
                    render(compose(prefix, matches.filter(tag => typeof tag === "string" && tag !== ""
                        && !existing.has(tag))));
                }
            } catch {
                // Suggestions can fail without blocking typed tags or form submission.
            }
        }

        function update() {
            close();
            const prefix = entry.value.trim();
            if ([...prefix].length >= 2 && entry === document.activeElement) {
                timer = setTimeout(() => load(prefix), 180);
            }
        }

        function keydown(event) {
            if (event.key === "Escape") {
                const open = !list.hidden;
                close();
                return open;
            }
            if (!list.hidden && (event.key === "ArrowDown" || event.key === "ArrowUp")) {
                const options = list.children;
                const step = event.key === "ArrowDown" ? 1 : -1;
                options[active]?.setAttribute("aria-selected", "false");
                active = active === -1 && step < 0 ? options.length - 1 : (active + step + options.length) % options.length;
                options[active].setAttribute("aria-selected", "true");
                entry.setAttribute("aria-activedescendant", options[active].id);
                options[active].scrollIntoView({ block: "nearest" });
                return true;
            }
            if (event.key === "Enter" && active >= 0) {
                selection(list.children[active]);
                return true;
            }
            return false;
        }

        entry.addEventListener("blur", close);
        return { list, close, update, keydown };
    }

    function enhance(source) {
        if (!source.form || source.disabled || source.readOnly || source.required || source.maxLength >= 0) return;

        const composer = document.createElement("div");
        composer.className = "fourcms-keywords";
        const field = document.createElement("div");
        field.className = "fourcms-keywords-field";
        const entry = document.createElement("input");
        entry.type = "text";
        entry.id = source.id;
        source.id += "-source";
        entry.className = "fourcms-keywords-entry";
        entry.autocomplete = "off";
        entry.enterKeyHint = "done";
        entry.placeholder = copy.prompt;
        for (const name of ["aria-describedby", "aria-invalid"]) {
            if (source.hasAttribute(name)) entry.setAttribute(name, source.getAttribute(name));
        }
        if (entry.getAttribute("aria-invalid") === "true") field.classList.add("is-invalid");
        const help = document.getElementById(source.dataset.fourcmsKeywords);
        if (help) help.textContent = copy.help;

        let original = source.value;
        let tags = parse(original);
        let baseline = tags.join(",");
        let editing = null;
        let composing = false;
        let buttons = [];
        const suggestions = enhanceSuggestions(entry, () => tags, tag => commit(tag));

        function proposal(submitted) {
            if (editing !== null && submitted.length === 1 && submitted[0] === tags[editing]) {
                return { values: tags, accepted: submitted };
            }
            const values = tags.filter((_, position) => position !== editing);
            const accepted = [...new Set(submitted)].filter(tag => !values.includes(tag));
            if (editing !== null && submitted.length && !accepted.length) return { values: tags, accepted };
            values.splice(editing ?? values.length, 0, ...accepted);
            return { values, accepted };
        }

        function synchronize() {
            if (composing) return;
            const submitted = parse(entry.value);
            const value = (editing !== null && !submitted.length ? tags : proposal(submitted).values).join(",");
            source.value = value === baseline ? original : value;
        }

        function commit(value, remaining = "", removeEmpty = false) {
            suggestions?.close();
            const previous = editing === null ? null : tags[editing];
            const submitted = parse(value);
            if (previous !== null && !submitted.length && !removeEmpty) {
                entry.value = remaining;
                synchronize();
                return;
            }
            const { values, accepted } = proposal(submitted);
            tags = values;
            editing = null;
            entry.value = remaining;
            render();
            synchronize();
            if (!submitted.length && previous !== null) notify(copy.removed(previous), "info");
            const rejected = [...new Set(submitted)].filter(tag => !accepted.includes(tag));
            if (rejected.length) notify(copy.duplicate(rejected), "info");
            if (accepted.length > 1) notify(copy.batch(accepted.length));
            if (accepted.length === 1 && accepted[0] !== previous) {
                notify(previous === null ? copy.added(accepted[0]) : copy.changed(accepted[0]));
            }
        }

        function edit(position) {
            if (composing) return;
            suggestions?.close();
            const originalLength = tags.length;
            const previousPosition = editing;
            if (entry.value.trim()) commit(entry.value);
            if (previousPosition !== null && position > previousPosition) position += tags.length - originalLength;
            editing = position;
            entry.value = tags[position];
            render();
            entry.focus();
            entry.select();
            notify(copy.editing(tags[position]), "info");
        }

        function removeTag(position, focusIndex) {
            if (position < 0 || position >= tags.length) return;
            const removed = tags[position];
            tags.splice(position, 1);
            if (editing !== null) {
                if (position === editing) {
                    editing = null;
                    entry.value = "";
                }
                else if (position < editing) editing--;
            }
            render();
            synchronize();
            notify(copy.removed(removed), "info");
            const target = buttons[focusIndex] ?? entry;
            target.focus();
        }

        function handleTagKey(event, position, index) {
            if (composing) return;
            if (event.key === "ArrowLeft" || event.key === "ArrowRight") {
                event.preventDefault();
                const direction = event.key === "ArrowLeft" ? -1 : 1;
                (buttons[index + direction] ?? entry).focus();
            }
            if (event.key === "Backspace" || event.key === "Delete") {
                event.preventDefault();
                removeTag(position, index);
            }
        }

        function render() {
            for (const item of buttons.map(button => button.parentElement)) item?.remove();
            buttons = [];
            tags.forEach((tag, position) => {
                const item = document.createElement("span");
                item.className = "fourcms-keywords-item";
                const button = document.createElement("button");
                button.className = "fourcms-keywords-tag";
                if (position === editing) {
                    button.classList.add("is-editing");
                    button.setAttribute("aria-current", "true");
                }
                button.type = "button";
                button.tabIndex = -1;
                button.textContent = tag;
                button.setAttribute("aria-label", copy.edit + " · " + tag);
                button.addEventListener("click", () => edit(position));
                const index = buttons.length;
                button.addEventListener("keydown", event => handleTagKey(event, position, index));
                const remove = document.createElement("button");
                remove.className = "fourcms-keywords-remove";
                remove.type = "button";
                remove.tabIndex = -1;
                remove.textContent = "×";
                remove.setAttribute("aria-label", copy.remove(tag));
                remove.addEventListener("click", event => {
                    event.stopPropagation();
                    removeTag(position, index);
                });
                remove.addEventListener("keydown", event => handleTagKey(event, position, index));
                item.append(button, remove);
                buttons.push(button);
                entry.before(item);
            });
        }

        function handleInput() {
            if (separators.test(entry.value)) {
                const parts = entry.value.split(separators);
                const remaining = parts.pop();
                commit(parts.join(","), remaining);
            } else {
                synchronize();
            }
            suggestions?.update();
        }

        entry.addEventListener("compositionstart", () => {
            composing = true;
            suggestions?.close();
        });
        entry.addEventListener("input", event => {
            if (event.isComposing) {
                composing = true;
                suggestions?.close();
            }
            if (!composing) handleInput();
        });
        entry.addEventListener("compositionend", () => {
            composing = false;
            handleInput();
        });
        entry.addEventListener("keydown", event => {
            if (composing || event.isComposing || event.keyCode === 229) return;
            if (suggestions?.keydown(event)) {
                event.preventDefault();
                return;
            }
            if (event.key === "Enter") {
                event.preventDefault();
                commit(entry.value, "", true);
            }
            if (event.key === "Escape" && editing !== null) {
                event.preventDefault();
                suggestions?.close();
                entry.value = "";
                editing = null;
                render();
                synchronize();
                dismissSnackbar();
            }
            if (event.key === "ArrowLeft" && entry.selectionStart === 0 && entry.selectionEnd === 0
                && !event.shiftKey && !event.ctrlKey && !event.metaKey && !event.altKey && buttons.length) {
                event.preventDefault();
                buttons.at(-1).focus();
            }
        });
        entry.addEventListener("paste", event => {
            if (composing) return;
            const value = event.clipboardData?.getData("text/plain");
            if (!value || !separators.test(value)) return;
            event.preventDefault();
            commit(entry.value.slice(0, entry.selectionStart) + value + entry.value.slice(entry.selectionEnd));
        });
        source.form.addEventListener("reset", event => {
            setTimeout(() => {
                if (event.defaultPrevented) return;
                suggestions?.close();
                composing = false;
                editing = null;
                entry.value = "";
                original = source.value;
                tags = parse(original);
                baseline = tags.join(",");
                render();
                synchronize();
                dismissSnackbar();
            });
        });

        field.addEventListener("click", event => {
            if (event.target === field) entry.focus();
        });
        field.append(entry);
        composer.append(field);
        if (suggestions) composer.append(suggestions.list);
        source.after(composer);
        render();
        synchronize();
        source.classList.add("fourcms-keywords-source");
        source.hidden = true;
    }

    document.querySelectorAll("textarea[data-fourcms-keywords]").forEach(enhance);
})();
