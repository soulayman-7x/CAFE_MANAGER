(() => {
    "use strict";

    function readStrings() {
        const body = document.body;
        if (!body) {
            return {};
        }
        return {
            networkError: body.dataset.i18nNetworkError || "Network error",
            unexpectedError: body.dataset.i18nUnexpectedError || "Unexpected error",
            currencySymbol: body.dataset.currencySymbol || "DH",
            confirmDefault: body.dataset.i18nConfirm || "Confirm",
            cancelDefault: body.dataset.i18nCancel || "Cancel"
        };
    }

    window.CafeI18n = {
        get(key, fallback = "") {
            const strings = readStrings();
            return strings[key] || fallback;
        }
    };
})();
