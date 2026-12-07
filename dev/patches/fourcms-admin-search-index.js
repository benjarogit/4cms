function enableNativeContinuation() {
    // File checks use this same asset with their own native continuation form.
    const form = document.querySelector("form[data-auto-continue]");
    if (!form) return;
    const timer = window.setTimeout(() => form.requestSubmit(), 3000);
    document.addEventListener("submit", () => clearTimeout(timer));
    window.addEventListener("pagehide", () => clearTimeout(timer));
}

function enableSearchIndex(workspace) {
    const selector = "[data-search-index-workspace]";
    const counterSelector = "#search-index-counter";
    const batchSelector = "form[data-index-batch]";
    const announcement = workspace.querySelector("[data-index-announcement]");
    const progress = workspace.querySelector("[data-index-progress]");
    const progressText = progress.querySelector("[role=status]");
    const connection = workspace.querySelector("[data-index-connection]");
    const connectionMessage = connection.querySelector("[data-index-connection-message]");
    const check = connection.querySelector("[data-index-check]");
    const recovery = connection.querySelector("[data-index-recovery]");
    let counter;
    let counterVisible = true;
    let observer;
    let nextBatch;
    let dismissCompletion;
    let busy = false;
    let mayAdvance = true;
    let pauseRequested = false;
    let needsCheck = false;
    let pageActive = true;

    function updateProgress() {
        const text = counter?.dataset.indexProgressText;
        progress.hidden = !pageActive || !mayAdvance || !text || counterVisible;
        const visibleText = progress.hidden ? "" : text;
        if (progressText.textContent !== visibleText) progressText.textContent = visibleText;
    }

    function observeCounter() {
        observer?.disconnect();
        counter = workspace.querySelector(counterSelector);
        counterVisible = true;
        if (counter && "IntersectionObserver" in window) {
            const header = document.querySelector(".fourcms-acp-top");
            const inset = header && getComputedStyle(header).position === "sticky" ? header.offsetHeight : 0;
            const rect = counter.getBoundingClientRect();
            counterVisible = rect.bottom > inset && rect.top < document.documentElement.clientHeight;
            observer = new IntersectionObserver(([entry]) => {
                counterVisible = entry.isIntersecting;
                updateProgress();
            }, { rootMargin: `-${inset}px 0px 0px 0px` });
            observer.observe(counter);
        }
        updateProgress();
    }

    function scheduleBatch() {
        clearTimeout(nextBatch);
        const form = workspace.querySelector("[data-auto-continue]");
        if (pageActive && mayAdvance && form) nextBatch = window.setTimeout(() => void submitBatch(form), 3000);
    }

    function showCompletion(text) {
        if (!text || !pageActive) return;
        clearTimeout(dismissCompletion);
        if (typeof window.fourcmsSnackbar === "function") {
            announcement.textContent = "";
            window.fourcmsSnackbar(text, "success");
            return;
        }
        announcement.textContent = text;
        dismissCompletion = window.setTimeout(() => { announcement.textContent = ""; }, 3000);
    }

    async function fetchState(url, options) {
        const controller = new AbortController();
        const deadline = window.setTimeout(() => controller.abort(), 60000);
        try {
            const response = await fetch(url, { ...options, signal: controller.signal });
            const page = new DOMParser().parseFromString(await response.text(), "text/html");
            const state = page.querySelector(selector);
            if (!state) throw new Error("Missing search index state");
            return { state, ok: response.ok };
        } finally {
            clearTimeout(deadline);
        }
    }

    function renderState(state) {
        const oldJob = workspace.querySelector("[data-index-job]");
        const active = document.activeElement;
        const focusWasInJob = oldJob.contains(active);
        const focusWasInInventory = workspace.querySelector("[data-index-inventory]").contains(active);
        const focusKey = active?.dataset.indexFocus;
        const detailsOpen = !!oldJob.querySelector("details[open]");
        for (const part of ["[data-index-feedback]", "[data-index-job]", "[data-index-inventory]"]) {
            workspace.querySelector(part).replaceWith(state.querySelector(part));
        }
        const newJob = workspace.querySelector("[data-index-job]");
        if (detailsOpen && newJob.querySelector("details")) newJob.querySelector("details").open = true;
        observeCounter();
        if (focusWasInJob || focusWasInInventory) {
            const matchingLink = active?.matches("a[href]") && [...newJob.querySelectorAll("a[href]")]
                .find(link => link.getAttribute("href") === active.getAttribute("href"));
            const target = focusKey ? workspace.querySelector(`[data-index-focus="${focusKey}"]`) : matchingLink || null;
            (target ?? counter ?? workspace.querySelector("[data-index-start] button")).focus({ preventScroll: true });
        }
        showCompletion(state.querySelector("[data-index-completion]")?.dataset.indexCompletion);
    }

    async function checkSavedStatus(reportConnection = true) {
        clearTimeout(nextBatch);
        mayAdvance = false;
        updateProgress();
        needsCheck = true;
        connection.hidden = false;
        recovery.hidden = true;
        connectionMessage.textContent = connectionMessage.dataset.checking;
        check.disabled = true;
        try {
            const { state, ok } = await fetchState(workspace.dataset.indexRoute, { cache: "no-store" });
            if (!ok) throw new Error("Could not check the saved status");
            if (!pageActive) return;
            renderState(state);
            needsCheck = false;
            if (connection.contains(document.activeElement)) {
                (counter ?? workspace.querySelector("[data-index-start] button")).focus({ preventScroll: true });
            }
            connectionMessage.textContent = connection.dataset.recovered;
            recovery.hidden = true;
            connection.hidden = !reportConnection || !workspace.querySelector(batchSelector);
        } catch {
            connectionMessage.textContent = connection.dataset.checkFailed;
            recovery.hidden = false;
        } finally {
            check.disabled = false;
        }
    }

    async function submitBatch(form, button) {
        clearTimeout(nextBatch);
        if (!pageActive || busy || needsCheck) return;
        if (form.matches("[data-index-start]")) mayAdvance = true;
        connection.hidden = true;
        announcement.textContent = "";
        const data = new FormData(form);
        if (button?.name) data.append(button.name, button.value);
        busy = true;
        try {
            const { state, ok } = await fetchState(form.getAttribute("action"), { method: "POST", body: new URLSearchParams(data) });
            if (!pageActive) return;
            if (!ok) mayAdvance = false;
            renderState(state);
            if (ok && pauseRequested) {
                pauseRequested = false;
                const next = workspace.querySelector(batchSelector);
                const pause = next?.querySelector("[name=pause_auto]");
                busy = false;
                if (pause) return await submitBatch(next, pause);
            }
        } catch {
            if (pageActive) await checkSavedStatus();
        } finally {
            pauseRequested = false;
            busy = false;
            scheduleBatch();
        }
    }

    workspace.addEventListener("submit", event => {
        const form = event.target;
        if (!form.matches(`[data-index-start], ${batchSelector}`)) return;
        event.preventDefault();
        if (event.submitter?.name === "pause_auto") {
            mayAdvance = false;
            clearTimeout(nextBatch);
            updateProgress();
            if (busy) {
                pauseRequested = true;
                return;
            }
        }
        void submitBatch(form, event.submitter);
    });
    check.addEventListener("click", () => { if (!busy && !check.disabled) void checkSavedStatus(); });
    progress.querySelector("a").addEventListener("click", event => {
        if (!counter) return;
        event.preventDefault();
        counter.focus({ preventScroll: true });
        counter.scrollIntoView({ block: "start" });
    });
    window.addEventListener("resize", observeCounter);
    window.addEventListener("pagehide", () => {
        pageActive = false;
        clearTimeout(nextBatch);
        announcement.textContent = "";
        updateProgress();
    });
    window.addEventListener("pageshow", event => {
        if (event.persisted) {
            pageActive = true;
            void checkSavedStatus(false);
        }
    });
    const initialCompletion = workspace.querySelector("[data-index-completion]");
    if (initialCompletion) {
        const url = new URL(location.href);
        url.searchParams.delete("index_receipt");
        try {
            history.replaceState(history.state, "", url);
        } catch {
            // A used receipt still opens the completed card without a snackbar.
        }
        showCompletion(initialCompletion.dataset.indexCompletion);
    }
    observeCounter();
    scheduleBatch();
}

const workspace = document.querySelector("[data-search-index-workspace]");
if (workspace && "fetch" in window && "AbortController" in window) enableSearchIndex(workspace);
else enableNativeContinuation();
