(() => {
    const statuses = document.querySelectorAll("form [data-fourcms-upload-status]");

    for (const status of statuses) {
        const form = status.closest("form");
        form.addEventListener("submit", event => {
            if (!event.defaultPrevented) {
                status.textContent = status.dataset.fourcmsUploadStatus;
            }
        });
    }

    window.addEventListener("pageshow", event => {
        if (!event.persisted) return;
        for (const status of statuses) {
            status.textContent = "";
        }
    });
})();
