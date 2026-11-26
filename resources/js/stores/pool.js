import $ from 'jquery';

$(function () {
    function open(dialog) {
        if (dialog && !dialog.open) {
            dialog.showModal();
        }
    }

    $(document).on('click', '[data-open-pool-finalize]', function () {
        open(document.getElementById('store-pool-finalize-dialog'));
    });

    $(document).on('click', '[data-open-dialog]', function () {
        open(document.getElementById($(this).data('open-dialog')));
    });

    $(document).on('click', '[data-open-reverse]', function () {
        const dialog = document.getElementById('store-pool-reverse-dialog');

        if (!dialog) {
            return;
        }

        $(dialog).find('[data-reverse-form]').attr('action', $(this).data('action'));
        $(dialog).find('[data-reverse-amount]').text($(this).data('amount'));
        $(dialog).find('textarea').val('');
        open(dialog);
    });

    $(document).on('click', '[data-close-pool-finalize], [data-close-dialog]', function () {
        const dialog = $(this).closest('dialog')[0];

        if (dialog) {
            dialog.close();
        }
    });

    $('dialog').on('click', function (event) {
        if (event.target === this) {
            this.close();
        }
    });

    $('dialog[data-reopen]').each(function () {
        open(this);
    });
});
