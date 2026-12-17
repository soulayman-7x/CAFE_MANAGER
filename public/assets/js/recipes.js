document.addEventListener('DOMContentLoaded', function () {
    const targetModeRadios = document.querySelectorAll('input[name="target_mode"]');
    const variantBox = document.getElementById('target-variant-box');
    const addonBox = document.getElementById('target-addon-box');
    const isSubInput = document.getElementById('is-sub-recipe-input');
    const variantSelect = document.getElementById('variant-id-select');
    const addonSelect = document.getElementById('addon-id-select');

    function syncTargetVisibility() {
        const checked = document.querySelector('input[name="target_mode"]:checked');
        const mode = checked ? checked.value : 'variant';

        if (variantBox) {
            variantBox.classList.toggle('hidden', mode !== 'variant');
        }
        if (addonBox) {
            addonBox.classList.toggle('hidden', mode !== 'addon');
        }
        if (isSubInput) {
            isSubInput.value = mode === 'sub' ? '1' : '0';
        }
        if (variantSelect && mode !== 'variant') {
            variantSelect.value = '';
        }
        if (addonSelect && mode !== 'addon') {
            addonSelect.value = '';
        }
    }

    targetModeRadios.forEach(function (radio) {
        radio.addEventListener('change', syncTargetVisibility);
    });
    syncTargetVisibility();

    const rowsBody = document.getElementById('recipe-rows-body');
    const addBtn = document.getElementById('add-recipe-row-btn');
    const template = document.getElementById('recipe-row-template');

    function bindRow(row) {
        const kindSelect = row.querySelector('.line-kind-select');
        const targetSelect = row.querySelector('.line-target-select');
        const removeBtn = row.querySelector('.remove-recipe-row-btn');

        function filterTargets() {
            if (!kindSelect || !targetSelect) {
                return;
            }
            const kind = kindSelect.value;
            Array.from(targetSelect.options).forEach(function (opt) {
                if (opt.value === '') {
                    opt.hidden = false;
                    return;
                }
                const optKind = opt.getAttribute('data-kind') || 'item';
                const hidden = optKind !== kind;
                opt.hidden = hidden;
                if (hidden && opt.selected) {
                    targetSelect.value = '';
                }
            });
        }

        if (kindSelect) {
            kindSelect.addEventListener('change', filterTargets);
            filterTargets();
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                if (rowsBody && rowsBody.querySelectorAll('tr').length > 1) {
                    row.remove();
                }
            });
        }
    }

    if (rowsBody) {
        rowsBody.querySelectorAll('tr').forEach(bindRow);
    }

    if (addBtn && template && rowsBody) {
        addBtn.addEventListener('click', function () {
            const clone = template.content.firstElementChild.cloneNode(true);
            rowsBody.appendChild(clone);
            bindRow(clone);
        });
    }
});
