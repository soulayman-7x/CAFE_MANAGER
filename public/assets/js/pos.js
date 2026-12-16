(() => {
    "use strict";

    const payloadEl = document.getElementById("pos-data");
    if (!payloadEl) return;

    const data = JSON.parse(payloadEl.textContent || "{}");
    const state = { order: null, selectedProduct: null, category: "all" };
    const byId = (id) => document.getElementById(id);
    const money = (amount) => window.CafeMoney.format(amount);
    const t = (key, replacements = {}) => {
        let value = data.i18n[key] || "";
        Object.entries(replacements).forEach(([name, replacement]) => {
            value = value.replace(`:${name}`, String(replacement));
        });
        return value;
    };
    const orderStatus = (value) => ({ open: t("statusOpen"), held: t("statusHeld"), confirmed: t("statusConfirmed"), completed: t("statusCompleted"), cancelled: t("statusCancelled") })[value] || value;
    const paymentStatus = (value) => ({ unpaid: t("paymentUnpaid"), partial: t("paymentPartial"), paid: t("paymentPaid"), refunded: t("paymentRefunded") })[value] || value;

    function make(tag, className = "", text = "") {
        const el = document.createElement(tag);
        if (className) el.className = className;
        if (text !== "") el.textContent = text;
        return el;
    }

    function showModal(id) { byId(id).classList.remove("hidden"); byId(id).classList.add("flex"); }
    function hideModal(id) { byId(id).classList.add("hidden"); byId(id).classList.remove("flex"); }
    function currentOrderId() { return state.order ? Number(state.order.order.id) : 0; }
    function activeProduct(productId) { return (data.products || []).find((product) => Number(product.id) === Number(productId)); }

    function setBusy(button, busy) {
        if (!button) return;
        button.disabled = busy;
        button.setAttribute("aria-busy", busy ? "true" : "false");
    }

    async function request(action, button) {
        setBusy(button, true);
        try { return await action(); } finally { setBusy(button, false); }
    }

    async function loadOrder(orderId) {
        const result = await window.CafeApi.get(`${data.apiBase}/orders/${orderId}`);
        state.order = result;
        const order = result.order;
        byId("pos-order-type").value = order.order_type;
        byId("pos-table").value = order.table_id || "";
        byId("pos-open-orders").value = order.id;
        renderOrder();
    }

    async function ensureOrder() {
        if (currentOrderId()) return currentOrderId();
        const type = byId("pos-order-type").value;
        const tableId = byId("pos-table").value;
        if (type === "dine_in" && !tableId) {
            window.CafeApi.toast(t("tableRequired"), "warning");
            throw new Error(t("tableRequired"));
        }
        const result = await window.CafeApi.post(`${data.apiBase}/orders`, {
            order_type: type,
            table_id: tableId ? Number(tableId) : null,
        }, { idempotent: true });
        state.order = result;
        byId("pos-open-orders").value = result.order.id;
        window.CafeApi.toast(t("orderCreated"), "success");
        renderOrder();
        return currentOrderId();
    }

    function renderCartItem(item) {
        const row = make("article", "py-3");
        const line = make("div", "flex items-start justify-between gap-3");
        const description = make("div", "min-w-0");
        description.append(make("p", "text-sm font-bold text-ink-primary", `${item.product_name_snapshot} — ${item.variant_name_snapshot}`));
        if (item.addons && item.addons.length) {
            description.append(make("p", "mt-0.5 text-xs text-ink-muted", item.addons.map((addon) => addon.addon_name_snapshot).join("، ")));
        }
        if (item.notes) description.append(make("p", "mt-1 text-xs text-ink-muted", item.notes));
        line.append(description, make("p", "shrink-0 text-sm font-bold text-ink-primary", money(item.total)));
        row.append(line);

        const controls = make("div", "mt-3 flex items-center justify-between gap-2");
        const stepper = make("div", "inline-flex items-center rounded-lg border border-line-border bg-surface-card");
        [["−", "decrease", t("qtyDecrease")], ["+", "increase", t("qtyIncrease")]].forEach(([label, action, aria]) => {
            const button = make("button", "inline-flex min-h-[38px] min-w-[38px] items-center justify-center text-sm font-bold text-ink-primary hover:bg-surface-bg", label);
            button.type = "button";
            button.dataset.itemAction = action;
            button.dataset.itemId = item.id;
            button.setAttribute("aria-label", aria);
            stepper.append(button);
            if (action === "decrease") stepper.append(make("span", "min-w-10 px-2 text-center text-xs font-bold text-ink-primary", String(item.quantity)));
        });
        const remove = make("button", "btn-secondary min-h-[38px] px-3 py-1.5 text-xs", t("removeItem"));
        remove.type = "button";
        remove.dataset.itemAction = "remove";
        remove.dataset.itemId = item.id;
        controls.append(stepper, remove);
        row.append(controls);
        return row;
    }

    function renderOrder() {
        const cart = byId("pos-cart");
        cart.replaceChildren();
        const detailLink = byId("pos-detail-link");
        const order = state.order ? state.order.order : null;
        if (!order) {
            cart.append(make("p", "py-10 text-center text-sm text-ink-muted", t("cartEmpty")));
            byId("pos-order-heading").textContent = data.i18n.newSale || "";
            byId("pos-order-meta").textContent = "—";
            detailLink.classList.add("hidden");
            ["subtotal", "discount", "tax", "total", "remaining"].forEach((field) => { byId(`pos-${field}`).textContent = money("0.00"); });
            byId("pos-notes").value = "";
            return;
        }
        (state.order.items || []).forEach((item) => cart.append(renderCartItem(item)));
        if (!(state.order.items || []).length) cart.append(make("p", "py-10 text-center text-sm text-ink-muted", t("noItems")));

        byId("pos-order-heading").textContent = order.order_number;
        byId("pos-order-meta").textContent = `${orderStatus(order.status)} · ${paymentStatus(order.payment_status)}`;
        detailLink.href = `${data.ordersUrl}/${order.id}`;
        detailLink.classList.remove("hidden");
        byId("pos-subtotal").textContent = money(order.subtotal);
        byId("pos-discount").textContent = money(order.discount);
        byId("pos-tax").textContent = money(order.tax_amount);
        byId("pos-total").textContent = money(order.total);
        byId("pos-remaining").textContent = money(Math.max(0, Number(order.total) - Number(order.paid_amount)).toFixed(2));
        byId("pos-notes").value = order.notes || "";
        const discountInput = byId("pos-discount-percent");
        if (discountInput) discountInput.value = order.discount_percent || "0";
        byId("pos-hold").textContent = order.status === "held" ? (data.i18n.resume || "") : (data.i18n.hold || byId("pos-hold").textContent);
        byId("pos-confirm").disabled = !["open", "held"].includes(order.status);
        byId("pos-pay").disabled = !data.permissions.pay || order.status === "cancelled" || Number(order.total) <= 0 || order.payment_status === "paid";
    }

    function renderProductOptions(product) {
        const options = byId("pos-product-options");
        options.replaceChildren();
        const variants = make("fieldset", "space-y-2");
        variants.append(make("legend", "text-sm font-bold text-ink-primary", data.i18n.selectVariantAddons || ""));
        (product.variants || []).forEach((variant, index) => {
            const label = make("label", "flex min-h-[44px] cursor-pointer items-center justify-between gap-3 rounded-lg border border-line-border px-3 py-2 hover:bg-surface-bg");
            const start = make("span", "flex items-center gap-2 text-sm font-semibold text-ink-primary");
            const input = document.createElement("input");
            input.type = "radio"; input.name = "pos_variant"; input.value = variant.id; input.checked = index === 0;
            start.append(input, document.createTextNode(variant[`name_${document.documentElement.lang}`] || variant.name_ar));
            label.append(start, make("span", "text-sm font-bold text-brand-primary", money(variant.price)));
            variants.append(label);
        });
        options.append(variants);

        (product.addon_groups || []).forEach((group) => {
            const fieldset = make("fieldset", "space-y-2 border-t border-line-border pt-4");
            fieldset.dataset.addonGroup = group.id;
            fieldset.dataset.min = group.min_select;
            fieldset.dataset.max = group.max_select;
            fieldset.append(make("legend", "text-sm font-bold text-ink-primary", group[`name_${document.documentElement.lang}`] || group.name_ar));
            (group.items || []).forEach((addon) => {
                const label = make("label", "flex min-h-[44px] cursor-pointer items-center justify-between gap-3 rounded-lg border border-line-border px-3 py-2 hover:bg-surface-bg");
                const start = make("span", "flex items-center gap-2 text-sm text-ink-primary");
                const input = document.createElement("input");
                input.type = "checkbox"; input.value = addon.id; input.dataset.addon = "1";
                start.append(input, document.createTextNode(addon[`name_${document.documentElement.lang}`] || addon.name_ar));
                label.append(start, make("span", "text-xs font-bold text-brand-primary", money(addon.price)));
                fieldset.append(label);
            });
            options.append(fieldset);
        });
        const note = document.createElement("textarea");
        note.id = "pos-item-note"; note.rows = 2; note.maxLength = 300; note.className = "input-field resize-y"; note.placeholder = data.i18n.itemNote || "";
        options.append(note);
    }

    function openProduct(productId) {
        const product = activeProduct(productId);
        if (!product) return;
        state.selectedProduct = product;
        byId("pos-product-modal-title").textContent = product[`name_${document.documentElement.lang}`] || product.name_ar;
        renderProductOptions(product);
        showModal("pos-product-modal");
    }

    function paymentLine(amount = "") {
        const wrap = make("div", "rounded-xl border border-line-border p-3");
        const grid = make("div", "grid grid-cols-1 gap-3 sm:grid-cols-2");
        const method = document.createElement("select"); method.className = "input-field"; method.dataset.paymentMethod = "1";
        [["cash", t("methodCash")], ["card", t("methodCard")], ["other", t("methodOther")]].forEach(([value, label]) => { const option = new Option(label, value); method.add(option); });
        const value = document.createElement("input"); value.type = "number"; value.min = "0.01"; value.step = "0.01"; value.className = "input-field"; value.dataset.paymentAmount = "1"; value.value = amount; value.setAttribute("aria-label", t("amount"));
        const tendered = document.createElement("input"); tendered.type = "number"; tendered.min = "0"; tendered.step = "0.01"; tendered.className = "input-field"; tendered.dataset.paymentTendered = "1"; tendered.placeholder = t("tendered");
        const reference = document.createElement("input"); reference.type = "text"; reference.maxLength = 120; reference.className = "input-field"; reference.dataset.paymentReference = "1"; reference.placeholder = t("reference");
        grid.append(method, value, tendered, reference); wrap.append(grid);
        const remove = make("button", "mt-3 text-xs font-semibold text-status-danger", t("removePaymentLine")); remove.type = "button"; remove.dataset.removePaymentLine = "1"; wrap.append(remove);
        return wrap;
    }

    function openPayment() {
        if (!currentOrderId()) { window.CafeApi.toast(t("selectOrderFirst"), "warning"); return; }
        const remaining = Math.max(0, Number(state.order.order.total) - Number(state.order.order.paid_amount)).toFixed(2);
        const lines = byId("pos-payment-lines"); lines.replaceChildren(paymentLine(remaining)); showModal("pos-payment-modal");
    }

    function filterProducts() {
        const query = byId("pos-search").value.trim().toLowerCase();
        let shown = 0;
        document.querySelectorAll("[data-product-id]").forEach((button) => {
            const product = activeProduct(button.dataset.productId);
            const names = `${product.name_ar} ${product.name_fr}`.toLowerCase();
            const visible = (state.category === "all" || String(product.category_id) === state.category) && names.includes(query);
            button.classList.toggle("hidden", !visible); if (visible) shown += 1;
        });
        byId("pos-no-products").classList.toggle("hidden", shown !== 0);
    }

    async function mutateOrder(path, body, button, options = {}) {
        if (!currentOrderId()) { window.CafeApi.toast(t("selectOrderFirst"), "warning"); return; }
        const response = await request(() => window.CafeApi.request(`${data.apiBase}/orders/${currentOrderId()}${path}`, { method: options.method || "POST", body, idempotent: !!options.idempotent }), button);
        state.order = response; renderOrder();
        if (!options.silent) window.CafeApi.toast(t("orderSaved"), "success");
    }

    document.addEventListener("DOMContentLoaded", () => {
        byId("pos-product-grid").addEventListener("click", (event) => { const button = event.target.closest("[data-product-id]"); if (button) openProduct(button.dataset.productId); });
        byId("pos-categories").addEventListener("click", (event) => {
            const button = event.target.closest("[data-category]"); if (!button) return;
            state.category = button.dataset.category;
            document.querySelectorAll("[data-category]").forEach((item) => { item.className = item === button ? "btn-primary shrink-0 px-3 py-2 text-xs min-h-[40px]" : "btn-secondary shrink-0 px-3 py-2 text-xs min-h-[40px]"; item.setAttribute("aria-selected", item === button ? "true" : "false"); });
            filterProducts();
        });
        byId("pos-search").addEventListener("input", filterProducts);
        byId("pos-open-orders").addEventListener("change", async (event) => { if (event.target.value) await loadOrder(event.target.value); else { state.order = null; renderOrder(); } });
        ["pos-product-modal-close", "pos-product-modal-cancel"].forEach((id) => byId(id).addEventListener("click", () => hideModal("pos-product-modal")));
        ["pos-payment-modal-close", "pos-payment-modal-cancel"].forEach((id) => byId(id).addEventListener("click", () => hideModal("pos-payment-modal")));

        byId("pos-add-item").addEventListener("click", async (event) => {
            const product = state.selectedProduct; if (!product) return;
            const addonIds = [];
            for (const group of byId("pos-product-options").querySelectorAll("[data-addon-group]")) {
                const selected = [...group.querySelectorAll("[data-addon]:checked")];
                const min = Number(group.dataset.min || 0); const max = Number(group.dataset.max || 0);
                if (selected.length < min) { window.CafeApi.toast(t("addonRequired", { count: min }), "warning"); return; }
                if (max > 0 && selected.length > max) { window.CafeApi.toast(t("addonMaximum", { count: max }), "warning"); return; }
                selected.forEach((input) => addonIds.push(Number(input.value)));
            }
            const variant = byId("pos-product-options").querySelector("input[name='pos_variant']:checked");
            if (!variant) return;
            await request(async () => {
                const id = await ensureOrder();
                const detail = await window.CafeApi.post(`${data.apiBase}/orders/${id}/items`, { variant_id: Number(variant.value), quantity: "1.000", addon_ids: addonIds, notes: byId("pos-item-note").value || null });
                state.order = detail; renderOrder(); hideModal("pos-product-modal"); window.CafeApi.toast(t("orderSaved"), "success");
            }, event.currentTarget);
        });

        byId("pos-cart").addEventListener("click", async (event) => {
            const button = event.target.closest("[data-item-action]"); if (!button || !state.order) return;
            const item = state.order.items.find((candidate) => Number(candidate.id) === Number(button.dataset.itemId)); if (!item) return;
            if (button.dataset.itemAction === "remove") { await mutateOrder(`/items/${item.id}`, {}, button, { method: "DELETE" }); return; }
            const quantity = Math.max(0.001, Number(item.quantity) + (button.dataset.itemAction === "increase" ? 1 : -1)).toFixed(3);
            await mutateOrder(`/items/${item.id}`, { quantity, notes: item.notes || null, line_discount: item.discount || "0.00" }, button, { method: "PUT" });
        });

        byId("pos-hold").addEventListener("click", (event) => mutateOrder(state.order && state.order.order.status === "held" ? "/resume" : "/hold", {}, event.currentTarget));
        byId("pos-confirm").addEventListener("click", async (event) => { await mutateOrder("/confirm", {}, event.currentTarget, { silent: true }); window.CafeApi.toast(t("orderConfirmed"), "success"); });
        byId("pos-pay").addEventListener("click", openPayment);
        byId("pos-apply-discount")?.addEventListener("click", (event) => mutateOrder("/discount", { discount_percent: byId("pos-discount-percent").value || "0", discount_fixed: "0.00" }, event.currentTarget));
        byId("pos-split")?.addEventListener("click", (event) => mutateOrder("/split", { parts: Number(byId("pos-split-parts").value || 2) }, event.currentTarget));
        byId("pos-move")?.addEventListener("click", (event) => mutateOrder("/move-table", { table_id: Number(byId("pos-move-table").value || 0) }, event.currentTarget));
        byId("pos-merge")?.addEventListener("click", (event) => mutateOrder("/merge", { source_order_id: Number(byId("pos-merge-source").value || 0) }, event.currentTarget));
        byId("pos-save-notes").addEventListener("click", (event) => mutateOrder("/notes", { notes: byId("pos-notes").value || null }, event.currentTarget, { method: "PUT" }));
        byId("pos-cancel")?.addEventListener("click", (event) => mutateOrder("/cancel", { reason: byId("pos-cancel-reason").value || "" }, event.currentTarget));
        byId("pos-receipt").addEventListener("click", () => { if (!currentOrderId()) { window.CafeApi.toast(t("selectOrderFirst"), "warning"); return; } window.open(`${data.receiptUrl}/${currentOrderId()}/receipt`, "_blank", "noopener"); });

        byId("pos-add-payment-line").addEventListener("click", () => byId("pos-payment-lines").append(paymentLine()));
        byId("pos-payment-lines").addEventListener("click", (event) => { const button = event.target.closest("[data-remove-payment-line]"); if (button && byId("pos-payment-lines").children.length > 1) button.closest(".rounded-xl").remove(); });
        byId("pos-submit-payment").addEventListener("click", async (event) => {
            const lines = [...byId("pos-payment-lines").children].map((line) => ({ method: line.querySelector("[data-payment-method]").value, amount: line.querySelector("[data-payment-amount]").value, tendered_amount: line.querySelector("[data-payment-tendered]").value || null, reference: line.querySelector("[data-payment-reference]").value || null }));
            const response = await request(() => window.CafeApi.post(`${data.apiBase}/orders/${currentOrderId()}/pay`, { lines }, { idempotent: true }), event.currentTarget);
            state.order = response; renderOrder(); hideModal("pos-payment-modal"); window.CafeApi.toast(t("orderSaved"), "success");
        });

        if (data.initialOrderId) loadOrder(data.initialOrderId).catch(() => {});
        renderOrder(); filterProducts();
    });
})();
