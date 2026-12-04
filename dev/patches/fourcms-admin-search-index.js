{
    const form = document.querySelector("form[data-auto-continue]");
    if (form) {
        const timer = window.setTimeout(() => form.requestSubmit(), 3000);
        document.addEventListener("submit", () => clearTimeout(timer));
        window.addEventListener("pagehide", () => clearTimeout(timer));
    }
}
