// One transient message region for the whole suite. Loaded by the gallery header
// and the ACP keyword forms; other ACP pages follow in their own step.
(() => {
    const language = document.documentElement.lang.split("-")[0];
    const dismissLabel = { de: "Meldung schließen", es: "Cerrar aviso" }[language] ?? "Dismiss message";

    let region = null;
    let timer = 0;
    let close = null;

    function dismiss() {
        clearTimeout(timer);
        timer = 0;
        close?.remove();
        close = null;
        if (region) {
            region.textContent = "";
            region.hidden = true;
        }
    }

    function notify(message, tone = "success") {
        if (typeof message !== "string" || message === "") return;
        if (!region) {
            region = document.createElement("div");
            region.className = "fourcms-snackbar";
            region.setAttribute("role", "status");
            region.setAttribute("aria-live", "polite");
            region.setAttribute("aria-atomic", "true");
            region.hidden = true;
            document.body.append(region);
        }
        clearTimeout(timer);
        close?.remove();
        region.textContent = message;
        region.dataset.tone = tone;
        region.hidden = false;
        const button = document.createElement("button");
        button.type = "button";
        button.className = "fourcms-snackbar-close";
        button.setAttribute("aria-label", dismissLabel);
        button.textContent = "×";
        button.addEventListener("click", dismiss);
        region.append(button);
        close = button;
        const pause = () => clearTimeout(timer);
        const resume = () => {
            clearTimeout(timer);
            timer = setTimeout(dismiss, 6000);
        };
        region.onmouseenter = pause;
        region.onmouseleave = resume;
        region.onfocusin = pause;
        region.onfocusout = resume;
        region.onkeydown = event => {
            if (event.key === "Escape") {
                event.preventDefault();
                dismiss();
            }
        };
        timer = setTimeout(dismiss, 6000);
    }

    window.fourcmsSnackbar = window.fourcmsSnackbar || notify;
    window.fourcmsSnackbarDismiss = window.fourcmsSnackbarDismiss || dismiss;
})();
