(function () {
    'use strict';

    function clean(text) {
        return text.replace(/\s+/g, ' ').trim();
    }

    function getTitle(dialog) {
        var selector = dialog.getAttribute('data-title-selector');
        if (selector) {
            try {
                var selectedTitle = document.querySelector(selector);
                if (selectedTitle) {
                    return selectedTitle;
                }
            } catch (error) {
                // A stale or invalid theme selector falls back to the product heading.
            }
        }

        var name = clean(dialog.getAttribute('data-product-name') || '');
        var headings = document.querySelectorAll('h1');
        for (var index = 0; index < headings.length; index += 1) {
            if (clean(headings[index].textContent) === name) {
                return headings[index];
            }
        }
        return null;
    }

    function selectionIsInTitle(title) {
        var selection = window.getSelection && window.getSelection();
        return selection && selection.rangeCount === 1 && !selection.isCollapsed
            && clean(selection.toString()) !== ''
            && title.contains(selection.getRangeAt(0).startContainer)
            && title.contains(selection.getRangeAt(0).endContainer);
    }

    function sendCopy(dialog) {
        if (dialog.getAttribute('data-track') !== '1' || !window.fetch || !window.URLSearchParams) {
            return;
        }

        var form = dialog.querySelector('[data-ppo-form]');
        var body = new URLSearchParams();
        body.set('ppo_action', 'copy');
        body.set('ppo_ticket', form.elements.ppo_ticket.value);
        window.fetch(form.action, {method: 'POST', credentials: 'same-origin', body: body, keepalive: true})
            .catch(function () {});
    }

    var shownOnCopy = false;

    function openDialog(dialog) {
        if (!dialog || typeof dialog.showModal !== 'function') {
            return false;
        }
        if (dialog.open) {
            return true;
        }

        dialog.hidden = false;
        try {
            dialog.showModal();
            return true;
        } catch (error) {
            dialog.hidden = true;
            return false;
        }
    }

    document.addEventListener('copy', function (event) {
        var target = event.target;
        if (target && target.closest && target.closest('input, textarea, [contenteditable]')) {
            return;
        }

        var dialog = document.querySelector('[data-ppo-offer]');
        var title = dialog && getTitle(dialog);
        if (!title || !selectionIsInTitle(title) || event.isTrusted === false || event.defaultPrevented) {
            return;
        }

        sendCopy(dialog);
        if (!shownOnCopy) {
            // Let the browser finish the native copy before moving focus into the dialog.
            window.setTimeout(function () {
                shownOnCopy = openDialog(dialog);
            }, 0);
        }
    });

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) {
            return;
        }

        var dialog = document.querySelector('[data-ppo-offer]');
        var link = target.closest('[data-ppo-link]');
        if (link && !event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey
            && openDialog(dialog)) {
            event.preventDefault();
        }
        if (dialog && dialog.open && target.closest('[data-ppo-close]')) {
            dialog.close();
        }
    });
})();
