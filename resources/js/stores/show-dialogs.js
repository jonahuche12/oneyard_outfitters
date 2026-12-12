import $ from 'jquery';

// Fill the shared "close earlier day" dialog for the chosen day.
$(function () {
    $(document).on('click', '[data-late-close-open]', function () {
        const dialog = document.getElementById('late-close-dialog');

        if (!dialog) {
            return;
        }

        const $b = $(this);

        $('#late-close-form').attr('action', $b.attr('data-action'));
        $('#late-close-record').val($b.attr('data-id'));
        $('#late-close-date').text($b.attr('data-date'));
        $('#late-close-opened').text($b.attr('data-opened'));
        $('#late-close-cash, #late-close-bank, #late-close-reason').val('');
        $('#late-close-form p.text-red-600').remove();

        if (typeof dialog.showModal === 'function' && !dialog.open) {
            dialog.showModal();
        }
    });
});
