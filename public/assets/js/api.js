(() => {
    "use strict";

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute("content") || "" : "";
    }

    function showToast(message, type = "error") {
        const container = document.getElementById("toast-container");
        if (!container) {
            return;
        }

        const item = document.createElement("div");
        const colorClass =
            type === "success"
                ? "bg-status-success text-white"
                : type === "warning"
                  ? "bg-status-warning text-white"
                  : "bg-status-danger text-white";

        item.className = `px-4 py-3 rounded-lg shadow-lg text-sm font-medium ${colorClass}`;
        item.setAttribute("role", "status");
        item.textContent = String(message || "");
        container.appendChild(item);

        window.setTimeout(() => {
            item.remove();
        }, 4500);
    }

    function generateUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === "function") {
            return window.crypto.randomUUID();
        }
        return "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, (c) => {
            const r = (Math.random() * 16) | 0;
            const v = c === "x" ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    async function request(url, options = {}) {
        const method = (options.method || "GET").toUpperCase();
        const headers = new Headers(options.headers || {});
        headers.set("Accept", "application/json");
        headers.set("X-Requested-With", "XMLHttpRequest");

        if (method !== "GET" && method !== "HEAD") {
            const csrf = getCsrfToken();
            if (csrf) {
                headers.set("X-CSRF-Token", csrf);
            }
            if (options.idempotent) {
                headers.set("X-Idempotency-Key", options.idempotencyKey || generateUuid());
            }
        }

        let body = options.body;
        if (body && !(body instanceof FormData) && typeof body === "object") {
            headers.set("Content-Type", "application/json");
            body = JSON.stringify(body);
        }

        try {
            const response = await fetch(url, {
                method,
                headers,
                body,
                credentials: "same-origin"
            });

            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload || payload.ok === false) {
                const msg =
                    (payload && payload.error && payload.error.message) ||
                    (window.CafeI18n ? window.CafeI18n.get("unexpectedError") : "Error");
                if (!options.silent) {
                    showToast(msg, "error");
                }
                const err = new Error(msg);
                err.status = response.status;
                err.payload = payload;
                throw err;
            }

            return payload.data;
        } catch (err) {
            if (!err || typeof err.status === "undefined") {
                const netMsg = window.CafeI18n ? window.CafeI18n.get("networkError") : "Network error";
                if (!options.silent) {
                    showToast(netMsg, "error");
                }
            }
            throw err;
        }
    }

    window.CafeApi = {
        request,
        get: (url, opts = {}) => request(url, { ...opts, method: "GET" }),
        post: (url, body, opts = {}) => request(url, { ...opts, method: "POST", body }),
        put: (url, body, opts = {}) => request(url, { ...opts, method: "PUT", body }),
        delete: (url, body, opts = {}) => request(url, { ...opts, method: "DELETE", body }),
        toast: showToast,
        uuid: generateUuid
    };
})();
