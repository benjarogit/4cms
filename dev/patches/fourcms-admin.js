(() => {
  const appearance = document.querySelector("[data-acp-theme]");
  const sidebar = document.querySelector(".fourcms-acp-sidebar");
  const compact = window.matchMedia("(max-width: 760px)");
  const systemTheme = window.matchMedia("(prefers-color-scheme: dark)");
  let preferred;

  try {
    preferred = sessionStorage.getItem("fourcms.acp.theme");
  } catch {
    // The system preference remains usable when storage is unavailable.
  }

  const applyTheme = () => {
    const dark = preferred === "dark" || (preferred !== "light" && systemTheme.matches);
    document.documentElement.dataset.bsTheme = dark ? "dark" : "light";
    appearance?.setAttribute("aria-pressed", String(dark));
  };

  applyTheme();
  systemTheme.addEventListener("change", applyTheme);
  if (appearance) {
    appearance.hidden = false;
    appearance.addEventListener("click", () => {
      preferred = document.documentElement.dataset.bsTheme === "dark" ? "light" : "dark";
      applyTheme();
      try {
        sessionStorage.setItem("fourcms.acp.theme", preferred);
      } catch {
        // The current page still reflects the chosen theme.
      }
    });
  }

  if (sidebar) {
    const adapt = () => { sidebar.open = !compact.matches; };
    compact.addEventListener("change", adapt);
    adapt();
  }
})();
