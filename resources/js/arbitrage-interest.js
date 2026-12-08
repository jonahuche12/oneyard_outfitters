import $ from 'jquery';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-interest-form]');
    if (!form) return;

    const $form = $(form);
    const $button = $form.find('button[type="submit"]');
    const label = $button.text();
    const $formError = $form.find('[data-form-error]');

    const clearErrors = () => {
        $form.find('[data-error-for]').addClass('hidden').text('');
        $formError.addClass('hidden').text('');
    };

    $form.on('submit', (event) => {
        event.preventDefault();
        if ($button.prop('disabled')) return;
        clearErrors();

        $button.prop('disabled', true).text('Sending…');

        $.ajax({
            url: form.getAttribute('action'),
            method: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            headers: { Accept: 'application/json' },
        })
            .done((response) => {
                $form.addClass('hidden');
                $('#interest-done').removeClass('hidden').text(response.message || 'Thank you. Your interest has been received.');
            })
            .fail((xhr) => {
                if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = xhr.responseJSON.errors;
                    Object.keys(errors).forEach((field) => {
                        $form.find('[data-error-for="' + field + '"]').removeClass('hidden').text(errors[field][0]);
                    });
                } else if (xhr.status === 429) {
                    $formError.removeClass('hidden').text('Too many attempts. Please wait a minute and try again.');
                } else {
                    $formError.removeClass('hidden').text('Something went wrong. Please try again.');
                }
                $button.prop('disabled', false).text(label);
            });
    });
});
