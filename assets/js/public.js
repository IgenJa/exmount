(function () {
    var toggle = document.querySelector("[data-nav-toggle]");
    var nav = document.querySelector("[data-nav]");
    if (toggle && nav) {
        toggle.addEventListener("click", function () {
            var open = nav.classList.toggle("is-open");
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
        });
    }

    document.querySelectorAll("[data-accordion]").forEach(function (item) {
        var button = item.querySelector("button");
        var answer = item.querySelector(".answer");
        if (!button || !answer) {
            return;
        }
        button.addEventListener("click", function () {
            var open = item.classList.toggle("is-open");
            button.setAttribute("aria-expanded", open ? "true" : "false");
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

    var countInput = document.querySelector("[data-participant-count]");
    var holder = document.querySelector("[data-participant-holder]");
    var template = document.querySelector("[data-participant-template]");
    function rebuild() {
        if (!countInput || !holder || !template) {
            return;
        }
        var count = parseInt(countInput.value, 10);
        if (!count || count < 1) {
            count = 1;
        }
        if (count > 30) {
            count = 30;
        }
        var existing = holder.querySelectorAll("[data-participant]");
        var index;
        for (index = existing.length; index < count; index += 1) {
            var node = template.content.cloneNode(true);
            node.querySelectorAll("[name]").forEach(function (input) {
                input.name = input.name.replace("__index__", String(index));
                if (input.id) {
                    input.id = input.id + "-" + index;
                }
            });
            node.querySelectorAll("label[for]").forEach(function (label) {
                label.htmlFor = label.htmlFor + "-" + index;
            });
            var title = node.querySelector("[data-person-label]");
            if (title) {
                title.textContent = (index + 1) + ". résztvevő";
            }
            holder.appendChild(node);
        }
        existing = holder.querySelectorAll("[data-participant]");
        for (index = count; index < existing.length; index += 1) {
            existing[index].remove();
        }
    }
    if (countInput) {
        countInput.addEventListener("change", rebuild);
    }
    document.querySelectorAll("[data-child-toggle]").forEach(function (select) {
        select.addEventListener("change", function () {
            var box = select.closest("[data-participant]");
            if (!box) {
                return;
            }
            var age = box.querySelector("[data-age-field]");
            if (age) {
                age.classList.toggle("hidden", select.value !== "1");
            }
        });
    });
})();
