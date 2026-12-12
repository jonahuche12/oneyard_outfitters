import $ from 'jquery';

$(function () {
    const recordDialog = document.getElementById('expense-record-dialog');
    const editDialog = document.getElementById('expense-edit-dialog');

    const open = (dialog) => {
        if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
            dialog.showModal();
        }
    };

    // Record expense dialog.
    if (recordDialog) {
        $(document).on('click', '[data-expense-record-open]', function () {
            open(recordDialog);
        });

        $(recordDialog).on('click', '[data-close-dialog]', function () {
            if (recordDialog.open) {
                recordDialog.close();
            }
        });

        // Reopen after a validation error so the message and typed values stay visible.
        if (recordDialog.hasAttribute('data-reopen-expense-record')) {
            open(recordDialog);
        }
    }

    // Edit expense dialog: fill it with the chosen expense's current values.
    if (editDialog) {
        $(document).on('click', '[data-expense-edit-open]', function () {
            const $button = $(this);

            $('#expense-edit-form').attr('action', $button.attr('data-action'));
            $('#expense-edit-id').val($button.attr('data-id'));
            $('#expense-edit-label').text($button.attr('data-label'));
            $('#expense-edit-amount').val($button.attr('data-amount'));
            $('#expense-edit-category').val($button.attr('data-category'));
            $('#expense-edit-payment').val($button.attr('data-payment'));
            $('#expense-edit-description').val($button.attr('data-description'));
            $('#expense-edit-reason').val('');
            $('#expense-edit-form [role="alert"]').remove();

            open(editDialog);
        });

        if (editDialog.hasAttribute('data-reopen-expense-edit')) {
            open(editDialog);
        }
    }
});
