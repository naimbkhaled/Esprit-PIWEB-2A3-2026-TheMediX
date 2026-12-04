document.addEventListener('DOMContentLoaded', function () {
    var container = document.getElementById('lines-container');
    var addBtn = document.getElementById('add-line-btn');
    var template = document.getElementById('line-template');

    if (!container || !addBtn || !template) {
        return;
    }

    function updateIndices() {
        var rows = container.querySelectorAll('.line-row');
        rows.forEach(function (row, idx) {
            var title = row.querySelector('.line-title');
            if (title) {
                title.textContent = 'Médicament #' + (idx + 1);
            }
            var removeBtn = row.querySelector('.remove-line-btn');
            if (removeBtn) {
                removeBtn.disabled = rows.length <= 1;
            }
        });
    }

    container.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.remove-line-btn');
        if (!btn) {
            return;
        }
        var rows = container.querySelectorAll('.line-row');
        if (rows.length <= 1) {
            return;
        }
        var row = btn.closest('.line-row');
        if (row) {
            row.remove();
            updateIndices();
        }
    });

    addBtn.addEventListener('click', function () {
        var fragment = template.content.cloneNode(true);
        container.appendChild(fragment);
        updateIndices();
    });

    updateIndices();
});
