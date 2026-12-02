(function () {
    var toggle = document.querySelector("[data-sidebar-toggle]");
    var sidebar = document.querySelector("[data-sidebar]");
    if (toggle && sidebar) {
        toggle.addEventListener("click", function () {
            var open = sidebar.classList.toggle("is-open");
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
        });
    }
    document.querySelectorAll("[data-confirm]").forEach(function (node) {
        node.addEventListener("submit", function (event) {
            var message = node.getAttribute("data-confirm");
            if (message && !window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
    var audience = document.querySelector("[data-audience]");
    var ages = document.querySelector("[data-age-groups]");
    function syncAges() {
        if (!audience || !ages) {
            return;
        }
        ages.classList.toggle("hidden", audience.value === "felnott");
    }
    if (audience) {
        audience.addEventListener("change", syncAges);
        syncAges();
    }
})();
