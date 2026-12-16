(() => {
    "use strict";

    document.addEventListener("DOMContentLoaded", () => {
        const container = document.getElementById("variants-container");
        const addBtn = document.getElementById("add-variant-btn");
        const template = document.getElementById("variant-row-template");
        if (!container || !addBtn || !template) {
            return;
        }

        let nextIndex = Number(container.dataset.nextIndex || container.children.length || 1);

        addBtn.addEventListener("click", () => {
            const clone = template.content.cloneNode(true);
            clone.querySelectorAll("[data-name-template]").forEach((el) => {
                const tpl = el.getAttribute("data-name-template");
                if (tpl) {
                    el.setAttribute("name", tpl.replace("__IDX__", String(nextIndex)));
                }
            });
            nextIndex += 1;
            container.appendChild(clone);
        });

        container.addEventListener("click", (event) => {
            const removeBtn = event.target.closest("[data-remove-variant]");
            if (!removeBtn) {
                return;
            }
            const rows = container.querySelectorAll("[data-variant-row]");
            if (rows.length <= 1) {
                return;
            }
            const row = removeBtn.closest("[data-variant-row]");
            if (row) {
                row.remove();
            }
        });
    });
})();
