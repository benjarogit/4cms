(() => {
    const separators = /[,\r\n]/;
    const parse = value => value.split(separators).map(keyword => keyword.trim()).filter(Boolean);
    const language = document.documentElement.lang.split("-")[0];
    const [instructions, remove] = {
        de: ["Enter oder Komma fügt ein Stichwort hinzu.", "Stichwort entfernen"],
        es: ["Intro o una coma añade una palabra clave.", "Eliminar palabra clave"],
    }[language] ?? ["Press Enter or comma to add a keyword.", "Remove keyword"];

    function enhance(source) {
        if (!source.form || source.disabled || source.readOnly || source.required || source.maxLength >= 0) return;

        const composer = document.createElement("div");
        composer.className = "fourcms-keywords";
        const list = document.createElement("ul");
        list.setAttribute("role", "list");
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
        if (help) help.textContent = instructions;

        let original = source.value;
        let keywords = parse(original);
        let baseline = keywords.join(",");
        function synchronize() {
            const draft = entry.value.trim();
            const value = (draft && !keywords.includes(draft) ? [...keywords, draft] : keywords).join(",");
            source.value = value === baseline ? original : value;
        }

        function render() {
            list.replaceChildren(...keywords.map((keyword, index) => {
                const item = document.createElement("li");
                const text = document.createElement("span");
                text.textContent = keyword;
                const button = document.createElement("button");
                button.type = "button";
                button.textContent = "×";
                button.setAttribute("aria-label", remove + " · " + keyword);
                button.addEventListener("click", () => {
                    keywords.splice(index, 1);
                    render();
                    synchronize();
                    (list.querySelectorAll("button")[index] ?? entry).focus();
                });
                item.append(text, button);
                return item;
            }));
            list.hidden = keywords.length === 0;
        }

        function add(value, draft = "") {
            for (const keyword of parse(value)) {
                if (!keywords.includes(keyword)) keywords.push(keyword);
            }
            entry.value = draft;
            render();
            synchronize();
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

        entry.addEventListener("input", event => {
            if (!event.isComposing) handleInput();
        });
        entry.addEventListener("compositionend", handleInput);
        entry.addEventListener("keydown", event => {
            if (event.key !== "Enter" || event.isComposing || event.keyCode === 229) return;
            event.preventDefault();
            add(entry.value);
        });
        entry.addEventListener("paste", event => {
            const value = event.clipboardData?.getData("text/plain");
            if (!value || !separators.test(value)) return;
            event.preventDefault();
            add(entry.value.slice(0, entry.selectionStart) + value + entry.value.slice(entry.selectionEnd));
        });
        source.form.addEventListener("reset", event => {
            setTimeout(() => {
                if (event.defaultPrevented) return;
                entry.value = "";
                original = source.value;
                keywords = parse(original);
                baseline = keywords.join(",");
                render();
            });
        });

        render();
        composer.append(list, entry);
        source.after(composer);
        source.classList.add("fourcms-keywords-source");
        source.hidden = true;
    }

    document.querySelectorAll("textarea[data-fourcms-keywords]").forEach(enhance);
})();
