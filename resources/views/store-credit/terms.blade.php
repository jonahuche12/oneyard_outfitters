@extends('layouts.public')

@section('content')
@php
    $version = (string) config('stores.credit_terms_version');
    $isDraft = str_starts_with($version, 'draft') || str_starts_with($version, 'placeholder');
    $grace = (int) config('stores.credit_late_grace_days');
    $rate = rtrim(rtrim(number_format((float) config('stores.credit_late_charge_percent'), 2, '.', ''), '0'), '.');
@endphp

<section class="bg-slate-950 text-white">
    <div class="mx-auto max-w-3xl px-6 py-12 sm:px-8">
        <p class="text-sm font-semibold uppercase tracking-[0.24em] text-amber-400">Oneyard Outfitters</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Credit terms and conditions</h1>
        <p class="mt-3 text-sm text-slate-300">Version {{ $version }}</p>
    </div>
</section>

<section class="bg-slate-50">
    <div class="mx-auto max-w-3xl space-y-6 px-6 py-10 sm:px-8">

        @if($isDraft)
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                <strong>Draft.</strong> These terms have not yet been reviewed and finalised. Do not rely on them until this notice is removed.
            </div>
        @endif

        <article class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 text-[15px] leading-7 text-slate-700 shadow-sm sm:p-8">

            <p>
                These terms apply when you accept a credit offer from Oneyard Outfitters ("we", "us") through the link we sent you ("the offer").
                By ticking the box on the offer page and submitting it, you agree to everything below. Please read it carefully.
            </p>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">1. The credit</h2>
                <p class="mt-2">
                    The offer states the amount we will advance to you ("the principal"), any commission, the total you must repay ("the total repayable"),
                    and the date you must repay by ("the due date"). Those figures are fixed when we create the offer and are the figures you agree to.
                    We advance the principal only after we approve your submission. Approval is at our discretion, and we may decline without giving reasons.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">2. Your promise to repay</h2>
                <p class="mt-2">
                    You promise to repay the total repayable, in full, on or before the due date. You may repay in instalments only if we agree in writing,
                    and the full amount remains due on the due date unless we say otherwise in writing. You will make payments to us through the channels we tell you,
                    and we will record each payment against your credit.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">3. Late payment</h2>
                <p class="mt-2">
                    If any part of the total repayable is still unpaid {{ $grace }} {{ \Illuminate\Support\Str::plural('day', $grace) }} after the due date,
                    you agree to pay a late charge of {{ $rate }}% of the unpaid balance for each 30 days (or part of 30 days) that the balance remains unpaid after that period.
                    You agree that this charge is a fair and reasonable measure of the cost to us of the delay, and not a penalty.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">4. Default</h2>
                <p class="mt-2">
                    You are in default if you do not pay the total repayable in full by the end of the {{ $grace }}-day period after the due date,
                    or if you gave us false information in your submission. When you are in default, everything you owe us becomes due immediately.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">5. What we may do if you default</h2>
                <p class="mt-2">
                    You agree that if you default we may take any steps the law allows to recover what you owe. This includes contacting you and the person
                    you gave as your contact details, appointing recovery agents or lawyers, and bringing a civil claim against you in a court of competent jurisdiction.
                    You agree to pay our reasonable costs of recovery, including reasonable legal fees and court costs, and any interest a court awards.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">6. Your information</h2>
                <p class="mt-2">
                    You confirm that your name, phone number, email address, residential address, and bank account details are correct and belong to you.
                    You allow us to use them to pay you, to contact you about this credit (by phone call, SMS, WhatsApp, or email), and to verify your identity.
                    You must tell us promptly if any of them changes while you owe us money.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">7. How we use your data</h2>
                <p class="mt-2">
                    We process your personal data only for this credit: to assess and approve it, to pay you, to collect repayments, and to recover amounts owed.
                    If you default we may share it with our lawyers, recovery agents and the courts, to the extent needed. We handle your data under the Nigeria Data Protection Act.
                    You may contact us to ask what we hold about you.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">8. Electronic consent</h2>
                <p class="mt-2">
                    When you tick the box and submit the offer page, we record the version of these terms, the date and time, and your internet address.
                    You agree that this record is your electronic signature and shows you read and accepted these terms.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">9. Changes</h2>
                <p class="mt-2">
                    The terms you accept are the version shown on the offer page when you submit it. If we later publish a new version, it does not change a credit you have already accepted.
                </p>
            </div>

            <div>
                <h2 class="text-lg font-semibold text-slate-950">10. Governing law and contact</h2>
                <p class="mt-2">
                    These terms are governed by the laws of the Federal Republic of Nigeria. For any question about your credit, contact us through
                    <a href="{{ url('/contact') }}" class="font-semibold text-amber-700 underline">our contact page</a>.
                </p>
            </div>
        </article>
    </div>
</section>
@endsection
