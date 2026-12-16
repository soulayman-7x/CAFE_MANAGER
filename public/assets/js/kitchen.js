(() => {
    "use strict";

    const payloadEl = document.getElementById("kitchen-data");
    if (!payloadEl) return;
    const data = JSON.parse(payloadEl.textContent || "{}");
    const byId = (id) => document.getElementById(id);
    let version = Number(data.version || 0);
    let tickets = data.tickets || [];
    let initialized = false;
    let cancelItemId = null;
    const knownIds = new Set(tickets.map((ticket) => Number(ticket.id)));

    const label = (prefix, value) => data.i18n[`${prefix}${value.charAt(0).toUpperCase()}${value.slice(1)}`] || value;
    const elapsedMinutes = (utc) => Math.max(0, Math.floor((Date.now() - new Date(`${utc}Z`).getTime()) / 60000));
    const waitClass = (minutes) => minutes >= Number(data.thresholds.critical) ? "text-status-danger" : minutes >= Number(data.thresholds.warning) ? "text-status-warning" : "text-status-success";

    function el(tag, className = "", text = "") {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== "") element.textContent = text;
        return element;
    }

    function ticketCard(ticket) {
        const card = el("article", "card overflow-hidden");
        const minutes = elapsedMinutes(ticket.created_at);
        const header = el("header", "border-b border-line-border bg-surface-bg p-4");
        const first = el("div", "flex items-start justify-between gap-3");
        const info = el("div", "min-w-0");
        info.append(el("p", "text-sm font-bold text-ink-primary", ticket.order_number));
        const context = ticket.table_number ? `${data.i18n.table}: ${ticket.table_number}` : (ticket.order_type === "delivery" ? data.i18n.delivery : data.i18n.takeaway);
        info.append(el("p", "mt-0.5 text-xs text-ink-muted", context));
        const status = el("span", "badge bg-brand-primary/10 text-brand-primary", label("ticket", ticket.status));
        first.append(info, status);
        const waiting = el("p", `mt-3 text-sm font-bold ${waitClass(minutes)}`);
        waiting.dataset.waitingAt = ticket.created_at;
        waiting.textContent = `${data.i18n.waitingTime}: ${minutes} ${data.i18n.minutes}`;
        header.append(first, waiting);
        card.append(header);

        const body = el("div", "divide-y divide-line-border");
        (ticket.items || []).forEach((item) => body.append(itemRow(item)));
        card.append(body);
        return card;
    }

    function itemRow(item) {
        const row = el("div", "p-4");
        const title = el("div", "flex items-start justify-between gap-3");
        const name = el("div", "min-w-0");
        name.append(el("p", "text-sm font-bold text-ink-primary", `${item.product_name_snapshot} — ${item.variant_name_snapshot}`));
        if (item.notes) name.append(el("p", "mt-1 text-xs text-ink-muted", item.notes));
        title.append(name, el("span", "shrink-0 text-sm font-bold text-ink-primary", String(item.quantity)));
        row.append(title);
        const actions = el("div", "mt-3 flex flex-wrap gap-2");
        const action = item.status === "pending" ? ["preparing", data.i18n.start, "btn-primary"] : item.status === "preparing" ? ["ready", data.i18n.ready, "btn-primary"] : item.status === "ready" ? ["served", data.i18n.served, "btn-secondary"] : null;
        if (action) {
            const button = el("button", `${action[2]} flex-1 min-h-[48px]`, action[1]);
            button.type = "button"; button.dataset.transitionItem = item.id; button.dataset.status = action[0];
            actions.append(button);
        }
        if (item.status === "cancelled" && data.canReopen) {
            const button = el("button", "btn-secondary flex-1 min-h-[48px]", data.i18n.reopenItem);
            button.type = "button"; button.dataset.reopenItem = item.id; actions.append(button);
        }
        if (["pending", "preparing", "ready"].includes(item.status) && data.canCancel) {
            const button = el("button", "btn-secondary min-h-[48px] px-3 text-xs text-status-danger", data.i18n.cancelItem);
            button.type = "button"; button.dataset.cancelItem = item.id; actions.append(button);
        }
        if (actions.childElementCount) row.append(actions);
        return row;
    }

    function render() {
        const container = byId("kitchen-tickets");
        container.replaceChildren();
        tickets.forEach((ticket) => container.append(ticketCard(ticket)));
        byId("kitchen-empty").classList.toggle("hidden", tickets.length > 0);
    }

    function refreshClocks() {
        document.querySelectorAll("[data-waiting-at]").forEach((node) => {
            const minutes = elapsedMinutes(node.dataset.waitingAt);
            node.className = `mt-3 text-sm font-bold ${waitClass(minutes)}`;
            node.textContent = `${data.i18n.waitingTime}: ${minutes} ${data.i18n.minutes}`;
        });
    }

    function playNewTicketSound() {
        try {
            const context = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = context.createOscillator(); const gain = context.createGain();
            oscillator.frequency.value = 880; gain.gain.setValueAtTime(0.05, context.currentTime);
            oscillator.connect(gain).connect(context.destination); oscillator.start(); oscillator.stop(context.currentTime + 0.12);
        } catch (_) { /* Audio can be blocked until first interaction. */ }
    }

    async function transition(itemId, suffix, body, button) {
        button.disabled = true;
        try {
            await window.CafeApi.post(`${data.apiBase.replace(/\/$/, "")}/items/${itemId}/${suffix}`, body);
            await load();
            window.CafeApi.toast(data.i18n.updated, "success");
        } finally { button.disabled = false; }
    }

    async function load() {
        const result = await window.CafeApi.get(`${data.pollUrl}?since=${version}`, { silent: true });
        if (!result.changed) { version = Number(result.version); return; }
        const incoming = result.tickets || [];
        if (initialized && incoming.some((ticket) => !knownIds.has(Number(ticket.id)))) playNewTicketSound();
        tickets = incoming; tickets.forEach((ticket) => knownIds.add(Number(ticket.id)));
        version = Number(result.version); render();
    }

    document.addEventListener("DOMContentLoaded", () => {
        render(); initialized = true;
        byId("kitchen-tickets").addEventListener("click", async (event) => {
            const transitionButton = event.target.closest("[data-transition-item]");
            if (transitionButton) { await transition(transitionButton.dataset.transitionItem, "transition", { status: transitionButton.dataset.status }, transitionButton); return; }
            const reopenButton = event.target.closest("[data-reopen-item]");
            if (reopenButton) { await transition(reopenButton.dataset.reopenItem, "reopen", {}, reopenButton); return; }
            const cancelButton = event.target.closest("[data-cancel-item]");
            if (cancelButton) { cancelItemId = cancelButton.dataset.cancelItem; byId("kitchen-cancel-reason").value = ""; byId("kitchen-cancel-modal").classList.remove("hidden"); byId("kitchen-cancel-modal").classList.add("flex"); }
        });
        const closeCancel = () => { byId("kitchen-cancel-modal").classList.add("hidden"); byId("kitchen-cancel-modal").classList.remove("flex"); cancelItemId = null; };
        ["kitchen-cancel-close", "kitchen-cancel-dismiss"].forEach((id) => byId(id).addEventListener("click", closeCancel));
        byId("kitchen-cancel-submit").addEventListener("click", async (event) => { if (!cancelItemId) return; await transition(cancelItemId, "cancel", { reason: byId("kitchen-cancel-reason").value }, event.currentTarget); closeCancel(); });
        window.setInterval(refreshClocks, 30000);
        window.CafePoll.start({ interval: 4000, request: load, onData: () => {}, onError: () => {} });
    });
})();
