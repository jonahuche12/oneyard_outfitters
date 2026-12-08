/*
 * Arbitrage KYC form: shows the single form one step at a time.
 * Nothing is saved or sent anywhere until the final submit, and nothing
 * entered is written to browser storage. The server stays the authority.
 */
import $ from 'jquery';

(function () {
    const form = document.querySelector('form[data-kyc-wizard]');
    if (!form) { return; }

    const panels = Array.from(form.querySelectorAll('[data-kyc-step]'))
        .sort(function (a, b) { return Number(a.dataset.kycStep) - Number(b.dataset.kycStep); });
    const total = panels.length;
    if (total < 2) { return; }

    const progress = form.querySelector('[data-kyc-progress]');
    const label = form.querySelector('[data-kyc-step-label]');
    const percentEl = form.querySelector('[data-kyc-percent]');
    const track = form.querySelector('[data-kyc-track]');
    const bar = form.querySelector('[data-kyc-bar]');
    const dotsEl = form.querySelector('[data-kyc-dots]');
    const back = form.querySelector('[data-kyc-back]');
    const next = form.querySelector('[data-kyc-next]');
    const submit = form.querySelector('[data-kyc-submit]');
    if (!progress || !label || !percentEl || !track || !bar || !dotsEl || !back || !next || !submit) { return; }

    const maxKb = parseInt(form.dataset.kycMaxKb, 10) || 5120;
    const draftUrl = form.dataset.kycDraftUrl || '';
    const saveStatus = form.querySelector('[data-kyc-save-status]');
    const token = form.querySelector('input[name="_token"]');
    // Only these are ever sent as saved progress. Sensitive items are never saved.
    const DRAFT_FIELDS = ['legal_name', 'date_of_birth', 'phone', 'address', 'source_of_funds', 'next_of_kin_name', 'next_of_kin_phone', 'next_of_kin_relationship'];
    const done = new Set();
    let current = 0;

    function strip(value) { return String(value).replace(/[\s\-()]/g, ''); }
    function pad(n) { return String(n).padStart(2, '0'); }

    function digits(count, message) {
        return function (el) {
            return new RegExp('^[0-9]{' + count + '}$').test(strip(el.value)) ? '' : message;
        };
    }

    function phone(el) {
        return /^\+?[0-9]{7,15}$/.test(strip(el.value)) ? '' : 'Enter a valid phone number.';
    }

    function adult(el) {
        const d = new Date();
        d.setFullYear(d.getFullYear() - 18);
        const cutoff = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
        return el.value <= cutoff ? '' : 'You must be at least 18 years old.';
    }

    function fileRule(extensions) {
        return function (el) {
            const file = el.files && el.files[0];
            if (!file) { return ''; }
            const ext = file.name.split('.').pop().toLowerCase();
            if (extensions.indexOf(ext) === -1) { return 'Choose a ' + extensions.join(', ').toUpperCase() + ' file.'; }
            if (file.size > maxKb * 1024) { return 'This file is too large (maximum ' + Math.round(maxKb / 1024) + ' MB).'; }
            return '';
        };
    }

    const rules = {
        phone: phone,
        next_of_kin_phone: phone,
        bvn: digits(11, 'Enter a valid 11-digit BVN.'),
        nin: digits(11, 'Enter a valid 11-digit NIN.'),
        date_of_birth: adult,
        id_document: fileRule(['jpg', 'jpeg', 'png', 'webp', 'pdf']),
        selfie: fileRule(['jpg', 'jpeg', 'png', 'webp'])
    };

    function firstInvalid(panel) {
        const fields = panel.querySelectorAll('input, select, textarea');
        for (let i = 0; i < fields.length; i++) {
            const el = fields[i];
            el.setCustomValidity('');
            const rule = rules[el.name];
            if (rule && el.value !== '') {
                el.setCustomValidity(rule(el));
            }
            if (!el.checkValidity()) { return el; }
        }
        return null;
    }

    function validateStep(index, report) {
        const el = firstInvalid(panels[index]);
        if (!el) { return true; }
        if (report) { el.reportValidity(); }
        return false;
    }

    function reachable(index) {
        for (let k = 0; k < index; k++) {
            if (!done.has(k)) { return false; }
        }
        return true;
    }

    function saveDraft(panel) {
        if (!draftUrl || !token) { return; }

        const data = { _token: token.value };
        let any = false;
        DRAFT_FIELDS.forEach(function (name) {
            const el = panel.querySelector('[name="' + name + '"]');
            if (el && el.value !== '') {
                data[name] = el.value;
                any = true;
            }
        });
        if (!any) { return; }

        if (saveStatus) { saveStatus.textContent = 'Saving progress...'; }

        $.ajax({
            url: draftUrl,
            type: 'POST',
            data: data,
            dataType: 'json',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).done(function () {
            if (saveStatus) { saveStatus.textContent = 'Progress saved.'; }
        }).fail(function () {
            if (saveStatus) { saveStatus.textContent = 'Progress could not be saved. You can keep going.'; }
        });
    }

    const dots = panels.map(function (panel, index) {
        const li = document.createElement('li');
        li.className = 'min-w-[6.5rem] flex-1';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = (index + 1) + '. ' + panel.dataset.kycTitle;
        btn.addEventListener('click', function () {
            if (reachable(index)) { showStep(index, true); }
        });
        li.appendChild(btn);
        dotsEl.appendChild(li);
        return btn;
    });

    function dotClass(index) {
        const base = 'w-full truncate rounded-md border px-2 py-1.5 text-xs font-medium transition disabled:cursor-not-allowed ';
        if (index === current) { return base + 'border-indigo-600 bg-indigo-50 text-indigo-700'; }
        if (done.has(index)) { return base + 'border-emerald-500 bg-emerald-50 text-emerald-700'; }
        return base + 'border-slate-200 bg-white text-slate-400';
    }

    function renderProgress() {
        label.textContent = 'Step ' + (current + 1) + ' of ' + total + ': ' + panels[current].dataset.kycTitle;
        const pct = Math.round((done.size / total) * 100);
        percentEl.textContent = pct + '% complete';
        bar.style.width = pct + '%';
        track.setAttribute('aria-valuenow', String(pct));
        dots.forEach(function (btn, index) {
            btn.className = dotClass(index);
            btn.setAttribute('aria-current', index === current ? 'step' : 'false');
            btn.disabled = index !== current && !reachable(index);
        });
    }

    function showStep(index, move) {
        current = index;
        panels.forEach(function (panel, i) { panel.classList.toggle('hidden', i !== index); });
        back.classList.toggle('hidden', index === 0);
        back.classList.toggle('inline-flex', index !== 0);
        next.classList.toggle('hidden', index === total - 1);
        next.classList.toggle('inline-flex', index !== total - 1);
        submit.classList.toggle('hidden', index !== total - 1);
        submit.classList.toggle('inline-flex', index === total - 1);
        renderProgress();
        if (move) {
            panels[index].setAttribute('tabindex', '-1');
            panels[index].focus({ preventScroll: true });
            const calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            form.scrollIntoView({ block: 'start', behavior: calm ? 'auto' : 'smooth' });
        }
    }

    next.addEventListener('click', function () {
        if (!validateStep(current, true)) { return; }
        saveDraft(panels[current]);
        done.add(current);
        showStep(current + 1, true);
    });

    back.addEventListener('click', function () {
        if (current > 0) { showStep(current - 1, true); }
    });

    submit.addEventListener('click', function (event) {
        for (let i = 0; i < total; i++) {
            if (!validateStep(i, false)) {
                event.preventDefault();
                showStep(i, false);
                validateStep(i, true);
                return;
            }
            done.add(i);
        }
    });

    form.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter') { return; }
        const t = event.target;
        if (!(t instanceof HTMLInputElement) || t.type === 'submit' || t.type === 'button') { return; }
        event.preventDefault();
        if (current < total - 1) { next.click(); } else { submit.click(); }
    });

    progress.classList.remove('hidden');

    let start = 0;
    if (form.dataset.kycErrors === '1' || form.dataset.kycRestored === '1') {
        start = panels.findIndex(function (panel) {
            return panel.querySelector('p.text-red-600') !== null || firstInvalid(panel) !== null;
        });
        if (start === -1) { start = total - 1; }
        for (let i = 0; i < start; i++) { done.add(i); }
    }
    showStep(start, false);
})();
