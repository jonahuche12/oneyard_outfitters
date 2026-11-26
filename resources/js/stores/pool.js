import $ from 'jquery';

$(function () {
    const dialog = document.getElementById('store-pool-finalize-dialog');

    if (!dialog) {
        return;
    }

    $(document).on('click', '[data-open-pool-finalize]', function () {
        dialog.showModal();
    });

    $(document).on('click', '[data-close-pool-finalize]', function () {
        dialog.close();
    });

    $(dialog).on('click', function (event) {
        if (event.target === dialog) {
            dialog.close();
        }
    });
});
