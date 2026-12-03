(function () {
    'use strict';

    function clean(text) {
        return text.replace(/[\u200B\u00AD]/g, '').replace(/\s+/g, ' ').trim().toLowerCase();
    }

    function selectedTitle(selector, productName) {
        var selection = window.getSelection && window.getSelection();
        if (!selection || selection.rangeCount !== 1 || selection.isCollapsed) {
            return false;
        }

        var range = selection.getRangeAt(0);
        var selectedText = clean(selection.toString());
        if (!selectedText) {
            return false;
        }

        function includesSelection(title) {
            return range.intersectsNode(title) && (clean(title.textContent).indexOf(selectedText) !== -1
                || (title.contains(range.startContainer) && title.contains(range.endContainer)));
        }

        if (selector) {
            try {
                var candidates = Array.from(document.querySelectorAll(selector));
                if (candidates.some(includesSelection)) {
                    return true;
                }
            } catch (error) {
                // A stale or invalid theme selector falls back to the product heading.
            }
        }

        var name = clean(productName || '');
        var headings = Array.from(document.querySelectorAll('h1'));
        var namedHeadings = name ? headings.filter(function (heading) {
            return clean(heading.textContent).indexOf(name) !== -1;
        }) : [];

        return namedHeadings.some(includesSelection) || (headings.length === 1 && includesSelection(headings[0]));
    }

    function getDialog() {
        var dialog = document.querySelector('[data-ppo-offer]');
        if (dialog) {
            return dialog;
        }
        var template = document.querySelector('[data-ppo-dialog-template]');
        var fallback = template && template.content && template.content.querySelector('[data-ppo-offer]');

        return fallback ? document.body.appendChild(fallback.cloneNode(true)) : null;
    }

    var pendingDialog;

    function loadDialog(url) {
        if (!pendingDialog) {
            pendingDialog = window.fetch(url, {mode: 'same-origin', credentials: 'same-origin', cache: 'no-store'})
                .then(function (response) {
                    return response.ok ? response.text() : '';
                })
                .then(function (markup) {
                    if (!markup) {
                        return null;
                    }
                    var parsed = new DOMParser().parseFromString(markup, 'text/html');
                    var dialog = parsed.querySelector('dialog[data-ppo-offer]');

                    return getDialog() || (dialog && document.body.appendChild(document.importNode(dialog, true)));
                })
                .catch(function () { return null; })
                .finally(function () { pendingDialog = null; });
        }

        return pendingDialog;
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

    function handleCopiedTitle(dialog) {
        if (!dialog) {
            return;
        }
        sendCopy(dialog);
        if (!shownOnCopy) {
            // Let the browser finish the native copy before moving focus into the dialog.
            window.setTimeout(function () {
                shownOnCopy = openDialog(dialog);
            }, 0);
        }
    }

    document.addEventListener('copy', function (event) {
        var target = event.target;
        if (event.isTrusted === false || (target && target.closest && target.closest('input, textarea, [contenteditable]'))) {
            return;
        }

        var dialog = getDialog();
        if (dialog && selectedTitle(dialog.getAttribute('data-title-selector'), dialog.getAttribute('data-product-name'))) {
            handleCopiedTitle(dialog);
        } else if (!dialog && window.productPriceOffer && window.fetch && typeof DOMParser !== 'undefined') {
            var offer = window.productPriceOffer;
            if (selectedTitle(offer.selector, offer.name)) {
                loadDialog(offer.dialogUrl).then(handleCopiedTitle);
            }
        }
    }, true);

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest) {
            return;
        }

        var link = target.closest('[data-ppo-link]');
        if (link && !event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey
            && openDialog(getDialog())) {
            event.preventDefault();
        }
        var close = target.closest('[data-ppo-close]');
        var dialog = close && close.closest('[data-ppo-offer]');
        if (dialog && dialog.open) {
            dialog.close();
        }
    });
})();
