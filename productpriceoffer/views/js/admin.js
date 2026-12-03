(function () {
    'use strict';

    function initialize() {
        var mode = document.getElementById('ppo-mode');
        if (mode) {
            var field = document.getElementById('ppo-recipient-field');
            var recipient = document.getElementById('ppo-recipient');
            var emailOnlyNote = document.getElementById('ppo-email-only-note');
            mode.addEventListener('change', function () {
                field.hidden = mode.value === 'store';
                recipient.disabled = field.hidden;
                recipient.required = !field.hidden;
                emailOnlyNote.hidden = mode.value !== 'mail';
            });
        }

        var scope = document.getElementById('ppo-all-categories');
        if (scope) {
            var picker = document.getElementById('ppo-category-picker');
            var categories = document.getElementById('ppo-categories');
            function updatePicker() {
                picker.hidden = scope.checked;
                categories.disabled = scope.checked;
            }
            scope.addEventListener('change', updatePicker);
            updatePicker();
        }

        document.querySelectorAll('.ppo-admin [data-ppo-confirm]').forEach(function (button) {
            button.form.addEventListener('submit', function (event) {
                if (!window.confirm(button.dataset.ppoConfirm)) {
                    event.preventDefault();
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize);
    } else {
        initialize();
    }
})();
