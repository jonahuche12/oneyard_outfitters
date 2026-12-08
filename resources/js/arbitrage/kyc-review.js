// Enables Approve as soon as the reviewer has opened the ID document and
// the full numbers. The server still refuses approval unless both views are
// logged; this only removes the need to reload the page.
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[data-kyc-approve]');
    if (!form) return;

    const button = form.querySelector('[data-kyc-approve-button]');
    const hint = form.querySelector('[data-kyc-hint]');
    const state = {
        numbers: form.dataset.seenNumbers === '1',
        id: form.dataset.seenId === '1',
    };

    const refresh = () => {
        const ready = state.numbers && state.id;
        if (button) button.disabled = !ready;
        if (hint) hint.classList.toggle('hidden', ready);
    };

    document.querySelectorAll('[data-kyc-file="id_document"]').forEach((link) => {
        link.addEventListener('click', () => {
            state.id = true;
            refresh();
        });
    });

    refresh();
});
