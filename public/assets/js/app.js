(() => {
    "use strict";

    document.addEventListener("DOMContentLoaded", () => {
        const sidebar = document.getElementById("app-sidebar");
        const backdrop = document.getElementById("sidebar-backdrop");
        const openBtn = document.getElementById("sidebar-open-btn");
        const closeBtn = document.getElementById("sidebar-close-btn");

        function toggleSidebar(open) {
            if (!sidebar || !backdrop) {
                return;
            }
            if (open) {
                sidebar.classList.remove("hidden");
                backdrop.classList.remove("hidden");
            } else {
                sidebar.classList.add("hidden");
                backdrop.classList.add("hidden");
            }
        }

        if (openBtn) {
            openBtn.addEventListener("click", () => toggleSidebar(true));
        }
        if (closeBtn) {
            closeBtn.addEventListener("click", () => toggleSidebar(false));
        }
        if (backdrop) {
            backdrop.addEventListener("click", () => toggleSidebar(false));
        }

        // Prevent double form submission on annotated forms
        document.querySelectorAll("form[data-submit-once]").forEach((form) => {
            form.addEventListener("submit", () => {
                const btn = form.querySelector('button[type="submit"]');
                if (btn) {
                    btn.disabled = true;
                }
            });
        });

        // Custom modal close triggers
        document.querySelectorAll("[data-modal-close]").forEach((btn) => {
            btn.addEventListener("click", () => {
                const targetId = btn.getAttribute("data-modal-close");
                const modal = targetId ? document.getElementById(targetId) : btn.closest("[data-modal]");
                if (modal) {
                    modal.classList.add("hidden");
                }
            });
        });
    });

    window.CafeConfirm = function (message, onConfirm) {
        const dialog = document.getElementById("confirm-dialog");
        const msgEl = document.getElementById("confirm-dialog-message");
        const okBtn = document.getElementById("confirm-dialog-ok");
        const cancelBtn = document.getElementById("confirm-dialog-cancel");
        if (!dialog || !msgEl || !okBtn || !cancelBtn) {
            return;
        }

        msgEl.textContent = String(message || "");
        dialog.classList.remove("hidden");

        const cleanup = () => {
            dialog.classList.add("hidden");
            okBtn.replaceWith(okBtn.cloneNode(true));
            cancelBtn.replaceWith(cancelBtn.cloneNode(true));
        };

        document.getElementById("confirm-dialog-ok").addEventListener("click", () => {
            cleanup();
            if (typeof onConfirm === "function") {
                onConfirm();
            }
        });

        document.getElementById("confirm-dialog-cancel").addEventListener("click", cleanup);
    };
})();
