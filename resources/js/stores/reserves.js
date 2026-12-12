import $ from 'jquery';

// Open the shared confirm dialog for the chosen daily reserve.
$(function () {
    const dialog = document.getElementById('reserve-confirm-dialog');

    if (!dialog) {
        return;
    }

    $(document).on('click', '[data-reserve-open]', function () {
        const $button = $(this);

        $('#reserve-confirm-form').attr('action', $button.attr('data-action'));
        $('#reserve-id').val($button.attr('data-id'));
        $('#reserve-store').text($button.attr('data-store'));
        $('#reserve-day').text($button.attr('data-day'));
        $('#reserve-amount').text($button.attr('data-amount'));
        $('#reserve-account').val($('#reserve-account').attr('data-default') || '');
        $('#reserve-reference').val('');
        $('#reserve-note').val('');
        $('[data-reserve-error]').remove();

        if (typeof dialog.showModal === 'function' && !dialog.open) {
            dialog.showModal();
        }
    });

    // Reopen after a validation error so the message and typed values stay visible.
    if (dialog.hasAttribute('data-reopen-reserve') && !dialog.open && typeof dialog.showModal === 'function') {
        dialog.showModal();
    }
});
