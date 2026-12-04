(() => {
    const separators = /[,\r\n]/;
    const parse = value => value.split(separators).map(keyword => keyword.trim()).filter(Boolean);
    const language = document.documentElement.lang.split("-")[0];
    const copy = {
        de: {
            help: "Mit „Hinzufügen“, Enter oder Komma übernimmst du ein Stichwort.",
            add: "Hinzufügen", addLabel: "Stichwort hinzufügen", remove: "Stichwort entfernen",
            added: keyword => `„${keyword}“ hinzugefügt.`,
            batch: count => `${count} Stichwörter hinzugefügt.`,
            removed: keyword => `„${keyword}“ entfernt.`,
            duplicate: "Diese Stichwörter sind bereits in der Liste.",
        },
        es: {
            help: "Usa «Añadir», Intro o una coma para añadir una palabra clave.",
            add: "Añadir", addLabel: "Añadir palabra clave", remove: "Eliminar palabra clave",
            added: keyword => `Se añadió «${keyword}».`,
            batch: count => `Se añadieron ${count} palabras clave.`,
            removed: keyword => `Se eliminó «${keyword}».`,
            duplicate: "Estas palabras clave ya están en la lista.",
        },
    }[language] ?? {
        help: "Use Add, Enter or a comma to add a keyword.",
        add: "Add", addLabel: "Add keyword", remove: "Remove keyword",
        added: keyword => `Added “${keyword}”.`,
        batch: count => `Added ${count} keywords.`,
        removed: keyword => `Removed “${keyword}”.`,
        duplicate: "These keywords are already in the list.",
    };

    function enhance(source) {
        if (!source.form || source.disabled || source.readOnly || source.required || source.maxLength >= 0) return;

        const composer = document.createElement("div");
        composer.className = "fourcms-keywords";
        const list = document.createElement("ul");
        list.setAttribute("role", "list");
        const controls = document.createElement("div");
        controls.className = "fourcms-keywords-controls";
        const entry = document.createElement("input");
        entry.type = "text";
        entry.id = source.id;
        source.id += "-source";
        entry.className = source.className;
        entry.classList.add("fourcms-keywords-entry");
        entry.autocomplete = "off";
        for (const name of ["aria-describedby", "aria-invalid"]) {
            if (source.hasAttribute(name)) entry.setAttribute(name, source.getAttribute(name));
        }
        const help = document.getElementById(source.dataset.fourcmsKeywords);
        if (help) help.textContent = copy.help;
        const addButton = document.createElement("button");
        addButton.className = "fourcms-keywords-add";
        addButton.type = "button";
        addButton.textContent = copy.add;
        addButton.setAttribute("aria-label", copy.addLabel);
        const status = document.createElement("span");
        status.className = "fourcms-keywords-status";
        status.setAttribute("role", "status");

        let original = source.value;
        let keywords = parse(original);
        let baseline = keywords.join(",");
        let composing = false;
        let draft = "";
        function synchronize() {
            if (!composing) draft = entry.value.trim();
            const value = (draft && !keywords.includes(draft) ? [...keywords, draft] : keywords).join(",");
            source.value = value === baseline ? original : value;
            addButton.disabled = composing || draft === "";
        }

        function render() {
            list.replaceChildren(...keywords.map((keyword, index) => {
                const item = document.createElement("li");
                const text = document.createElement("span");
                text.textContent = keyword;
                const button = document.createElement("button");
                button.type = "button";
                button.textContent = "×";
                button.setAttribute("aria-label", copy.remove + " · " + keyword);
                button.addEventListener("click", () => {
                    keywords.splice(index, 1);
                    render();
                    synchronize();
                    (list.querySelectorAll("button")[index] ?? entry).focus();
                    status.textContent = copy.removed(keyword);
                });
                item.append(text, button);
                return item;
            }));
            list.hidden = keywords.length === 0;
        }

        function add(value, draft = "") {
            const submitted = parse(value);
            const previousCount = keywords.length;
            for (const keyword of submitted) {
                if (!keywords.includes(keyword)) keywords.push(keyword);
            }
            const added = keywords.length - previousCount;
            entry.value = draft;
            render();
            synchronize();
            if (submitted.length > 0) {
                status.textContent = added === 0 ? copy.duplicate
                    : added === 1 ? copy.added(keywords[previousCount]) : copy.batch(added);
            }
        }

        function handleInput() {
            if (separators.test(entry.value)) {
                const parts = entry.value.split(separators);
                const draft = parts.pop();
                add(parts.join(","), draft);
            } else {
                synchronize();
            }
        }

        function beginComposition() {
            composing = true;
            addButton.disabled = true;
        }

        entry.addEventListener("compositionstart", beginComposition);
        entry.addEventListener("input", event => {
            if (event.isComposing) beginComposition();
            else if (!composing) handleInput();
        });
        entry.addEventListener("compositionend", () => {
            composing = false;
            handleInput();
        });
        addButton.addEventListener("click", () => {
            if (composing) return;
            add(entry.value);
            entry.focus();
        });
        entry.addEventListener("keydown", event => {
            if (event.key !== "Enter" || composing || event.isComposing || event.keyCode === 229) return;
            event.preventDefault();
            add(entry.value);
        });
        entry.addEventListener("paste", event => {
            if (composing) return;
            const value = event.clipboardData?.getData("text/plain");
            if (!value || !separators.test(value)) return;
            event.preventDefault();
            add(entry.value.slice(0, entry.selectionStart) + value + entry.value.slice(entry.selectionEnd));
        });
        source.form.addEventListener("reset", event => {
            setTimeout(() => {
                if (event.defaultPrevented) return;
                composing = false;
                entry.value = "";
                original = source.value;
                keywords = parse(original);
                baseline = keywords.join(",");
                render();
                synchronize();
                status.textContent = "";
            });
        });

        render();
        synchronize();
        controls.append(entry, addButton);
        composer.append(list, controls, status);
        source.after(composer);
        source.classList.add("fourcms-keywords-source");
        source.hidden = true;
    }

    document.querySelectorAll("textarea[data-fourcms-keywords]").forEach(enhance);
})();
