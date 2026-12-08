// Local preview of the chosen ID and selfie. Files never leave the browser here
// and nothing is stored; object URLs are revoked when the file changes.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[data-kyc-wizard]');
    if (!form) return;
    const maxKb = parseInt(form.dataset.kycMaxKb || '5120', 10);

    form.querySelectorAll('[data-kyc-upload]').forEach((box) => {
        const input = box.querySelector('[data-kyc-input]');
        const sample = box.querySelector('[data-kyc-sample]');
        const img = box.querySelector('[data-kyc-img]');
        const doc = box.querySelector('[data-kyc-doc]');
        const name = box.querySelector('[data-kyc-name]');
        const error = box.querySelector('[data-kyc-error]');
        const clear = box.querySelector('[data-kyc-clear]');
        let url = null;

        const reset = () => {
            if (url) { URL.revokeObjectURL(url); url = null; }
            img.removeAttribute('src');
            img.classList.add('hidden');
            doc.classList.add('hidden');
            sample.classList.remove('hidden');
            clear.classList.add('hidden');
        };
        const fail = (message) => {
            input.value = '';
            reset();
            error.textContent = message;
            error.classList.remove('hidden');
        };

        input.addEventListener('change', () => {
            error.classList.add('hidden');
            reset();
            const file = input.files && input.files[0];
            if (!file) return;
            if (file.size > maxKb * 1024) return fail('This file is larger than ' + Math.round(maxKb / 1024) + ' MB. Choose a smaller one.');

            sample.classList.add('hidden');
            clear.classList.remove('hidden');
            if (file.type.indexOf('image/') === 0) {
                url = URL.createObjectURL(file);
                img.src = url;
                img.classList.remove('hidden');
            } else if (file.type === 'application/pdf') {
                name.textContent = file.name;
                doc.classList.remove('hidden');
            } else {
                fail('Choose a JPG, PNG, WebP or PDF file.');
            }
        });

        clear.addEventListener('click', () => {
            input.value = '';
            error.classList.add('hidden');
            reset();
            input.dispatchEvent(new Event('change'));
        });
    });
});
