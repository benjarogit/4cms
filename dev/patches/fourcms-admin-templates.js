(() => {
    const jump = document.querySelector("[data-template-difference]");
    const saved = document.getElementById("templates-saved");
    const draft = document.getElementById("templates-content");
    if (!jump || !saved?.readOnly || !draft?.readOnly) return;

    jump.hidden = false;
    jump.addEventListener("click", () => {
        const line = Number(jump.dataset.templateDifference);
        for (const area of [saved, draft]) {
            // Use the source line number, independent of UTF-8 byte offsets.
            // Disable visual wrapping so both panes align even on narrow screens.
            area.wrap = "off";
            const text = area.value;
            let start = 0;
            for (let row = 1; row < line; row++) {
                const next = text.indexOf("\n", start);
                if (next === -1) {
                    start = text.length;
                    break;
                }
                start = next + 1;
            }
            const end = text.indexOf("\n", start);
            area.setSelectionRange(start, end === -1 ? text.length : end);
            const height = parseFloat(getComputedStyle(area).lineHeight);
            area.scrollTop = Math.max(0, (line - 4) * height);
            area.scrollLeft = 0;
        }
        draft.focus({preventScroll: true});
        draft.scrollIntoView({block: "center", inline: "nearest"});
    });
})();
