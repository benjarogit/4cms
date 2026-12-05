{
    const form = document.querySelector("form[data-auto-continue]");
    if (form) {
        const timer = window.setTimeout(() => form.requestSubmit(), 3000);
        document.addEventListener("submit", () => clearTimeout(timer));
        window.addEventListener("pagehide", () => clearTimeout(timer));
    }
    const completion = document.querySelector("[data-index-completion]");
    if (completion) {
        const url = new URL(location.href);
        url.searchParams.delete("index_receipt");
        try {
            history.replaceState(history.state, "", url);
        } catch {
            // A used receipt still renders the completed card without a snackbar.
        }
        const dismiss = () => { completion.textContent = ""; };
        window.addEventListener("pagehide", dismiss, { once: true });
        completion.textContent = completion.dataset.indexCompletion;
        window.setTimeout(dismiss, 3000);
    }
}
