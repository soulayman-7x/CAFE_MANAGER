(() => {
    "use strict";

    function formatMoney(amount, withCurrency = true) {
        const raw = String(amount ?? "0").trim();
        const negative = raw.startsWith("-");
        const unsigned = raw.replace(/^[+-]/, "");
        const parts = unsigned.split(".");
        const whole = (parts[0] || "0").replace(/^0+(?=\d)/, "") || "0";
        const frac = (parts[1] || "00").padEnd(2, "0").slice(0, 2);
        const formatted = `${negative ? "-" : ""}${whole}.${frac}`;
        if (!withCurrency) {
            return formatted;
        }
        const symbol = window.CafeI18n ? window.CafeI18n.get("currencySymbol", "DH") : "DH";
        return `${formatted} ${symbol}`;
    }

    window.CafeMoney = { format: formatMoney };
})();
