(function () {
    'use strict';

    var table    = document.getElementById('rb-restaurants');
    var addBtn   = document.getElementById('rb-add');
    var template = document.getElementById('rb-row-template');
    if (!table || !addBtn || !template) {
        return;
    }
    var body  = table.querySelector('tbody');
    var index = body.querySelectorAll('.rb-row').length + 1000; // never collides with server-side indexes

    addBtn.addEventListener('click', function () {
        var html = template.innerHTML.replace(/__i__/g, String(index++));
        body.insertAdjacentHTML('beforeend', html);
        var inputs = body.querySelectorAll('.rb-row:last-child input[type="text"]');
        if (inputs.length) {
            inputs[0].focus();
        }
    });

    body.addEventListener('click', function (event) {
        if (!event.target.classList.contains('rb-remove')) {
            return;
        }
        var row  = event.target.closest('.rb-row');
        var slug = row.querySelector('input[name$="[slug]"]').value;
        if (!slug || window.confirm((window.rbAdmin && rbAdmin.confirmRemove ? rbAdmin.confirmRemove : 'Delete “%s”?').replace('%s', slug))) {
            row.remove();
        }
    });
})();
