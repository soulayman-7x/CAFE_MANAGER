document.addEventListener('DOMContentLoaded', function () {
    const tbody = document.getElementById('po-lines-body');
    const addBtn = document.getElementById('add-po-line-btn');
    const template = document.getElementById('po-line-template');

    function bindRow(row) {
        const removeBtn = row.querySelector('.remove-po-line-btn');
        if (removeBtn) {
            removeBtn.addEventListener('click', function () {
                if (tbody && tbody.querySelectorAll('tr').length > 1) {
                    row.remove();
                }
            });
        }
    }

    if (tbody) {
        tbody.querySelectorAll('tr').forEach(bindRow);
    }

    if (addBtn && template && tbody) {
        addBtn.addEventListener('click', function () {
            const clone = template.content.firstElementChild.cloneNode(true);
            tbody.appendChild(clone);
            bindRow(clone);
        });
    }
});
