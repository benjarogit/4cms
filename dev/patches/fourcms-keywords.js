(() => {
    const separators = /[,\r\n]/;
    const parse = value => value.split(separators).map(tag => tag.trim()).filter(Boolean);
    const language = document.documentElement.lang.split("-")[0];
    const copy = {
        de: {
            help: "Enter oder Komma übernimmt einen Tag. Zum Ändern antippen oder mit Pfeil links und Enter wählen. Leeren Text mit Enter entfernen.",
            prompt: "Tag eingeben",
            edit: "Tag bearbeiten",
            added: tag => `„${tag}“ hinzugefügt.`,
            batch: count => `${count} Tags übernommen.`,
            changed: tag => `Tag zu „${tag}“ geändert.`,
            removed: tag => `„${tag}“ entfernt.`,
            duplicate: "Diese Tags sind bereits in der Liste.",
        },
        es: {
            help: "Confirma con Intro o coma. Para editar, toca una etiqueta o elígela con la flecha izquierda e Intro. Borra el texto y pulsa Intro para quitarla.",
            prompt: "Añadir etiqueta",
            edit: "Editar etiqueta",
            added: tag => `Se añadió «${tag}».`,
            batch: count => `Se guardaron ${count} etiquetas.`,
            changed: tag => `Se cambió la etiqueta a «${tag}».`,
            removed: tag => `Se eliminó «${tag}».`,
            duplicate: "Estas etiquetas ya están en la lista.",
        },
    }[language] ?? {
        help: "Add tags with Enter or a comma. To edit, tap a tag or select it with Left Arrow and Enter. Clear its text and press Enter to remove it.",
        prompt: "Add tag",
        edit: "Edit tag",
        added: tag => `Added “${tag}”.`,
        batch: count => `Applied ${count} tags.`,
        changed: tag => `Changed tag to “${tag}”.`,
        removed: tag => `Removed “${tag}”.`,
        duplicate: "These tags are already in the list.",
    };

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
        const status = document.createElement("span");
        status.className = "fourcms-keywords-status";
        status.setAttribute("role", "status");

        let original = source.value;
        let tags = parse(original);
        let baseline = tags.join(",");
        let editing = null;
        let composing = false;
        let buttons = [];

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
            if (!submitted.length && previous !== null) status.textContent = copy.removed(previous);
            if (submitted.length && !accepted.length) status.textContent = copy.duplicate;
            if (accepted.length > 1) status.textContent = copy.batch(accepted.length);
            if (accepted.length === 1 && accepted[0] !== previous) {
                status.textContent = previous === null ? copy.added(accepted[0]) : copy.changed(accepted[0]);
            }
        }

        function edit(position) {
            if (composing) return;
            const originalLength = tags.length;
            const previousPosition = editing;
            if (entry.value.trim()) commit(entry.value);
            if (previousPosition !== null && position > previousPosition) position += tags.length - originalLength;
            editing = position;
            entry.value = tags[position];
            render();
            entry.focus();
            entry.select();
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
                const removed = tags[position];
                tags.splice(position, 1);
                if (editing !== null && position < editing) editing--;
                render();
                synchronize();
                (buttons[index] ?? entry).focus();
                status.textContent = copy.removed(removed);
            }
        }

        function render() {
            for (const button of buttons) button.remove();
            buttons = [];
            tags.forEach((tag, position) => {
                if (position === editing) return;
                const button = document.createElement("button");
                button.className = "fourcms-keywords-tag";
                button.type = "button";
                button.tabIndex = -1;
                button.textContent = tag;
                button.setAttribute("aria-label", copy.edit + " · " + tag);
                button.addEventListener("click", () => edit(position));
                const index = buttons.length;
                button.addEventListener("keydown", event => handleTagKey(event, position, index));
                buttons.push(button);
            });
            entry.before(...buttons);
        }

        function handleInput() {
            if (separators.test(entry.value)) {
                const parts = entry.value.split(separators);
                const remaining = parts.pop();
                commit(parts.join(","), remaining);
            } else {
                synchronize();
            }
        }

        entry.addEventListener("compositionstart", () => { composing = true; });
        entry.addEventListener("input", event => {
            if (event.isComposing) composing = true;
            if (!composing) handleInput();
        });
        entry.addEventListener("compositionend", () => {
            composing = false;
            handleInput();
        });
        entry.addEventListener("keydown", event => {
            if (composing || event.isComposing || event.keyCode === 229) return;
            if (event.key === "Enter") {
                event.preventDefault();
                commit(entry.value, "", true);
            }
            if (event.key === "Escape" && editing !== null) {
                event.preventDefault();
                entry.value = "";
                editing = null;
                render();
                synchronize();
                status.textContent = "";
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
                composing = false;
                editing = null;
                entry.value = "";
                original = source.value;
                tags = parse(original);
                baseline = tags.join(",");
                render();
                synchronize();
                status.textContent = "";
            });
        });

        field.addEventListener("click", event => {
            if (event.target === field) entry.focus();
        });
        field.append(entry);
        composer.append(field, status);
        source.after(composer);
        render();
        synchronize();
        source.classList.add("fourcms-keywords-source");
        source.hidden = true;
    }

    document.querySelectorAll("textarea[data-fourcms-keywords]").forEach(enhance);
})();
