{
    const form = document.querySelector("[data-image-create-batch]");
    const indexPanel = form?.querySelector("#image-create-batch");
    const heading = indexPanel?.querySelector("h2");
    const list = form?.querySelector("[data-image-create-tabs]");
    if (list) {
        const tabs = [...list.querySelectorAll("a")];
        const panels = [...form.querySelectorAll("[data-image-create-entry]")];
        let handlingInvalid = false;
        const activate = index => {
            tabs.forEach((tab, position) => {
                const current = position === index;
                tab.tabIndex = current ? 0 : -1;
                tab.setAttribute("aria-selected", String(current));
                panels[position].hidden = !current;
            });
        };
        const select = index => {
            activate(index);
            const tab = tabs[index];
            tab.focus({ preventScroll: true });
            tab.scrollIntoView({ block: "nearest", inline: "nearest", behavior: "instant" });
            const entryTop = panels[index].getBoundingClientRect().top;
            const controlsBottom = indexPanel.getBoundingClientRect().bottom;
            if (entryTop < controlsBottom) {
                const behavior = matchMedia("(prefers-reduced-motion: reduce)").matches ? "instant" : "smooth";
                window.scrollBy({top: entryTop - controlsBottom - 12, behavior});
            }
        };
        list.setAttribute("role", "tablist");
        list.setAttribute("aria-labelledby", heading.id);
        tabs.forEach((tab, index) => {
            tab.setAttribute("role", "tab");
            tab.setAttribute("aria-controls", panels[index].id);
            panels[index].setAttribute("role", "tabpanel");
            panels[index].setAttribute("aria-labelledby", tab.id);
            tab.addEventListener("click", event => {
                event.preventDefault();
                select(index);
            });
            tab.addEventListener("keydown", event => {
                let next;
                switch (event.key) {
                    case "ArrowRight": next = (index + 1) % tabs.length; break;
                    case "ArrowLeft": next = (index + tabs.length - 1) % tabs.length; break;
                    case "Home": next = 0; break;
                    case "End": next = tabs.length - 1; break;
                    case " ": next = index; break;
                    default: return;
                }
                event.preventDefault();
                select(next);
            });
        });
        const fromLink = panels.findIndex(panel => location.hash === "#" + panel.id);
        const error = panels.findIndex(panel => panel.hasAttribute("data-entry-error"));
        activate(fromLink < 0 ? Math.max(0, error) : fromLink);

        // Native validation checks every entry, including ones hidden by the view.
        // Open the first invalid entry in time for the browser to focus its field.
        form.addEventListener("invalid", event => {
            const panel = event.target.closest("[data-image-create-entry]");
            if (!panel) return;
            if (!handlingInvalid) {
                handlingInvalid = true;
                activate(panels.indexOf(panel));
                setTimeout(() => { handlingInvalid = false; }, 0);
            } else if (panel.hidden) {
                event.preventDefault();
            }
        }, true);
    }
    if (indexPanel && location.hash === "#image-create-batch") {
        indexPanel.scrollIntoView({ block: "start", behavior: "instant" });
        indexPanel.focus({ preventScroll: true });
    }
}
