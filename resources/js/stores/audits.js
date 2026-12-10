import $ from 'jquery';

// Open the single audit dialog for the chosen item. The dialog never contains an expected quantity.
$(function () {
    const dialog = document.getElementById('audit-dialog');

    if (!dialog) {
        return;
    }

    $(document).on('click', '[data-audit-open]', function () {
        const $button = $(this);

        $('#audit-form').attr('action', $button.attr('data-action'));
        $('#audit-item-id').val($button.attr('data-item'));
        $('#audit-item-name').text($button.attr('data-name'));
        $('.js-audit-unit').text($button.attr('data-unit'));
        $('#audit-counted').val('');
        $('#audit-note').val('');
        $('[data-audit-error]').remove();

        if (typeof dialog.showModal === 'function' && !dialog.open) {
            dialog.showModal();
        }
    });

    // Reopen after a validation error so the message and typed values stay visible.
    if (dialog.hasAttribute('data-reopen-audit') && !dialog.open && typeof dialog.showModal === 'function') {
        dialog.showModal();
    }
});

// Redo dialog: item name and unit only; the expected quantity is never rendered.
$(function () {
    const dialog = document.getElementById('redo-dialog');

    if (!dialog) {
        return;
    }

    $(document).on('click', '[data-redo-open]', function () {
        const $button = $(this);

        $('#redo-form').attr('action', $button.attr('data-action'));
        $('#redo-audit-id').val($button.attr('data-audit'));
        $('#redo-item-name').text($button.attr('data-name'));
        $('.js-redo-unit').text($button.attr('data-unit'));
        $('#redo-counted').val('');
        $('#redo-reason').val('');
        $('#redo-note').val('');
        $('[data-redo-error]').remove();

        if (typeof dialog.showModal === 'function' && !dialog.open) {
            dialog.showModal();
        }
    });

    if (dialog.hasAttribute('data-reopen-redo') && !dialog.open && typeof dialog.showModal === 'function') {
        dialog.showModal();
    }
});
