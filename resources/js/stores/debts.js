import $ from 'jquery';

// Reopen a debt dialog after a validation error so the message and the typed values stay visible.
$(function () {
    $('dialog[data-reopen-debt]').each(function () {
        if (!this.open) {
            this.showModal();
        }
    });
});
