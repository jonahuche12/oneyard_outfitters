@extends('layouts.public')

@section('content')
@php
    $version = (string) config('stores.credit_terms_version');
    $isDraft = str_starts_with($version, 'draft') || str_starts_with($version, 'placeholder');
    $grace = (int) config('stores.credit_late_grace_days');
    $lateRate = (float) config('stores.credit_late_charge_percent');
    $hasLateCharge = $lateRate > 0;
    $rate = rtrim(rtrim(number_format($lateRate, 2, '.', ''), '0'), '.');

    $lender = config('stores.credit_lender_legal_name') ?: 'Oneyard Outfitters';
    $lenderRc = config('stores.credit_lender_rc_number');
    $lenderAddress = config('stores.credit_lender_address');
    $lenderLicence = config('stores.credit_lender_licence');
    $fccpcReg = config('stores.credit_fccpc_registration');
    $privacyContact = config('stores.credit_privacy_contact');
    $hasLenderDetails = $lenderRc || $lenderAddress || $lenderLicence || $fccpcReg;
@endphp

{{-- Hero --}}
<header class="bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-white print:bg-none print:text-black">
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-8 sm:py-12 print:py-4">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-amber-400 sm:text-sm print:text-slate-700">Oneyard Outfitters</p>
        <div class="mt-3 flex items-start gap-3 sm:gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-amber-300 ring-1 ring-white/15 sm:h-12 sm:w-12 print:hidden">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>
            </span>
            <div class="min-w-0">
                <h1 id="credit-terms-title" class="break-words text-2xl font-bold tracking-tight sm:text-4xl">Store credit terms and conditions</h1>
                @if($version !== '')
                    <span class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200 sm:text-xs print:border-slate-300 print:bg-transparent print:text-slate-700">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                        Version {{ $version }}
                    </span>
                @endif
            </div>
        </div>
    </div>
</header>

<section class="bg-slate-50 print:bg-white">
    <div class="mx-auto max-w-3xl space-y-4 px-3 py-6 sm:space-y-5 sm:px-8 sm:py-10 print:px-0 print:py-4">

        @if($isDraft)
            <div role="note" class="flex items-start gap-3 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 sm:p-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3 2 21h20L12 3Z"/><path d="M12 10v5M12 18h.01"/></svg>
                </span>
                <p class="min-w-0 pt-1.5"><strong>Draft.</strong> These terms have not yet been reviewed and finalised. Do not rely on them until this notice is removed.</p>
            </div>
        @endif

        <article aria-labelledby="credit-terms-title" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-3 text-[15px] leading-7 text-slate-700 shadow-sm sm:space-y-4 sm:p-6 print:space-y-3 print:border-0 print:p-0 print:shadow-none">

            {{-- Who we are + introduction --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                    </span>
                    <p class="min-w-0 break-words">
                        These terms apply when you accept a store credit offer from {{ $lender }} ("we", "us") through the link we sent you ("the offer").
                        Under a store credit offer, you take goods from our store now and pay for them later.
                        By ticking the box on the offer page and submitting it, you agree to everything below. Please read it carefully.
                    </p>
                </div>

                @if($hasLenderDetails)
                    <dl class="mt-3 grid gap-x-4 gap-y-1 border-t border-slate-200 pt-3 text-sm sm:grid-cols-2">
                        <div class="min-w-0 sm:col-span-2"><dt class="inline font-semibold text-slate-900">Seller:</dt> <dd class="inline break-words">{{ $lender }}</dd></div>
                        @if($lenderRc)
                            <div class="min-w-0"><dt class="inline font-semibold text-slate-900">RC number:</dt> <dd class="inline break-words">{{ $lenderRc }}</dd></div>
                        @endif
                        @if($lenderLicence)
                            <div class="min-w-0"><dt class="inline font-semibold text-slate-900">Licence:</dt> <dd class="inline break-words">{{ $lenderLicence }}</dd></div>
                        @endif
                        @if($fccpcReg)
                            <div class="min-w-0"><dt class="inline font-semibold text-slate-900">FCCPC registration:</dt> <dd class="inline break-words">{{ $fccpcReg }}</dd></div>
                        @endif
                        @if($lenderAddress)
                            <div class="min-w-0 sm:col-span-2"><dt class="inline font-semibold text-slate-900">Address:</dt> <dd class="inline break-words">{{ $lenderAddress }}</dd></div>
                        @endif
                    </dl>
                @endif
            </div>

            {{-- 1 --}}
            <section aria-labelledby="terms-clause-1" class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M4 4h2l2.2 11h9.5l2-7H7"/><circle cx="10" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/></svg>
                    </span>
                    <h2 id="terms-clause-1" class="text-base font-bold text-slate-950 sm:text-lg">1. The store credit</h2>
                </div>
                <p class="mt-3 break-words">
                    The offer states the goods you will take from our store, the price of those goods ("the purchase price"), the amount you must pay us ("the amount due"),
                    and the date you must pay by ("the due date"). The amount due is the purchase price. We do not charge interest, commission or any fee for giving you
                    time to pay, and we will not add any other charge to the amount due, other than anything these terms say below.
                    Those figures are fixed when we create the offer and are the figures you agree to.
                    We release the goods to you only after we approve your submission. Approval is at our discretion, and we may decline without giving reasons.
                </p>
            </section>

            {{-- 2 --}}
            <section aria-labelledby="terms-clause-2" class="rounded-xl border border-blue-100 bg-blue-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m9 12 2 2 4-4"/></svg>
                    </span>
                    <h2 id="terms-clause-2" class="text-base font-bold text-slate-950 sm:text-lg">2. Your promise to pay</h2>
                </div>
                <p class="mt-3 break-words">
                    You promise to pay the amount due, in full, on or before the due date. You may pay in instalments only if we agree in writing,
                    and the full amount remains due on the due date unless we say otherwise in writing. You will make payments to us through the channels we tell you,
                    and we will record each payment against your store credit.
                </p>
            </section>

            {{-- 3 --}}
            <section aria-labelledby="terms-clause-3" class="rounded-xl border border-amber-100 bg-amber-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                    <h2 id="terms-clause-3" class="text-base font-bold text-slate-950 sm:text-lg">3. Late payment</h2>
                </div>
                @if($hasLateCharge)
                    <p class="mt-3 break-words">
                        If any part of the amount due is still unpaid {{ $grace }} {{ \Illuminate\Support\Str::plural('day', $grace) }} after the due date,
                        you agree to pay a late charge of {{ $rate }}% of the unpaid balance for each 30 days (or part of 30 days) that the balance remains unpaid after that period.
                        The late charge is calculated on the unpaid balance of the amount due only. It is a simple charge, not a compound one:
                        we do not charge a late charge on an earlier late charge. The late charge is meant to cover the cost to us of the delay.
                    </p>
                @else
                    <p class="mt-3 break-words">
                        We do not charge interest or any late charge on your store credit. If you do not pay on the due date, the amount due stays the same,
                        but the steps described below may apply once the {{ $grace }}-day period after the due date has passed.
                    </p>
                @endif
            </section>

            {{-- 4 --}}
            <section aria-labelledby="terms-clause-4" class="rounded-xl border border-rose-100 bg-rose-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3 2 21h20L12 3Z"/><path d="M12 10v5M12 18h.01"/></svg>
                    </span>
                    <h2 id="terms-clause-4" class="text-base font-bold text-slate-950 sm:text-lg">4. Default</h2>
                </div>
                <p class="mt-3 break-words">
                    You are in default if you do not pay the amount due in full by the end of the {{ $grace }}-day period after the due date,
                    or if you gave us false information in your submission. When you are in default, everything you still owe us for this store credit becomes due immediately,
                    and we may refuse you further store credit. We will tell you in writing (by SMS, WhatsApp or email) that you are in default before we take any recovery step.
                </p>
            </section>

            {{-- 5 --}}
            <section aria-labelledby="terms-clause-5" class="rounded-xl border border-rose-100 bg-rose-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3v18M7 21h10M5 7h14"/><path d="m5 7-3 7a3 3 0 0 0 6 0L5 7ZM19 7l-3 7a3 3 0 0 0 6 0l-3-7Z"/></svg>
                    </span>
                    <h2 id="terms-clause-5" class="text-base font-bold text-slate-950 sm:text-lg">5. What we may do if you default</h2>
                </div>
                <p class="mt-3 break-words">
                    If you default, we may take any steps the law allows to recover what you owe. Before we do, we will contact you using the phone number, WhatsApp number
                    or email address you gave us and give you a reasonable opportunity to pay. The steps we may take include appointing recovery agents or lawyers
                    and bringing a civil claim against you in a court of competent jurisdiction.
                </p>
                <p class="mt-3 break-words">
                    If you gave us another person as a contact, we may contact that person only to reach you. We will not tell them how much you owe or why we are looking for you
                    beyond what is needed to reach you. We will not threaten you, harass you, shame you, or make your debt public.
                </p>
                <p class="mt-3 break-words">
                    You agree to pay our reasonable costs of recovery, including reasonable legal fees and court costs, and any interest a court awards.
                </p>
            </section>

            {{-- 6 --}}
            <section aria-labelledby="terms-clause-6" class="rounded-xl border border-sky-100 bg-sky-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-sky-100 text-sky-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/></svg>
                    </span>
                    <h2 id="terms-clause-6" class="text-base font-bold text-slate-950 sm:text-lg">6. Your information</h2>
                </div>
                <p class="mt-3 break-words">
                    You confirm that you are at least 18 years old and are able to enter into this agreement. You also confirm that your name, phone number, email address,
                    residential address, and any other details you gave us in your submission are correct and belong to you.
                    You allow us to use them to contact you about this store credit (by phone call, SMS, WhatsApp, or email) and to verify your identity.
                    You must tell us promptly if any of them changes while you owe us money.
                </p>
            </section>

            {{-- 7 --}}
            <section aria-labelledby="terms-clause-7" class="rounded-xl border border-violet-100 bg-violet-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"/><path d="M12 11v3M10.5 11h3"/></svg>
                    </span>
                    <h2 id="terms-clause-7" class="text-base font-bold text-slate-950 sm:text-lg">7. How we use your data</h2>
                </div>
                <div class="mt-3 space-y-3 break-words">
                    <p>
                        {{ $lender }} is the data controller for your personal data under the Nigeria Data Protection Act, 2023.
                        We hold your name, phone number, email address, residential address, the details of your store credit and payments,
                        and the record of your consent described below.
                    </p>
                    <p>
                        We use your data only for this store credit: to assess and approve it, to release your goods, to collect payments, to recover amounts owed,
                        to keep records the law requires, and to answer your questions and complaints. Our legal bases are your consent, the need to carry out the store credit with you,
                        our legal obligations, and our legitimate interest in recovering money owed to us.
                    </p>
                    <p>
                        We may share your data with the banks and payment providers that process your payments, the messaging and technology providers that help us contact you and run our systems,
                        our lawyers and recovery agents, the courts, and regulators, in each case only to the extent needed. If a provider handles your data outside Nigeria,
                        we make sure the transfer has the safeguards the Act requires.
                    </p>
                    <p>
                        We keep your data while the store credit is outstanding and afterwards only for as long as the law requires or as we need it to deal with claims.
                        Then we delete or anonymise it.
                    </p>
                    <p>
                        You may ask us for a copy of the data we hold about you, ask us to correct it, ask us to delete or restrict it, object to certain uses, ask for it in a portable form,
                        and withdraw any consent you gave. Withdrawing consent does not affect the store credit you already have or what you owe us.
                        To exercise these rights, contact us
                        @if($privacyContact) at <span class="font-semibold text-slate-900">{{ $privacyContact }}</span> or @endif
                        through <a href="{{ url('/contact') }}" class="rounded font-semibold text-amber-700 underline decoration-amber-300 underline-offset-2 hover:text-amber-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2">our contact page</a>.
                        You may also complain to the Nigeria Data Protection Commission.
                    </p>
                </div>
            </section>

            {{-- 8 --}}
            <section aria-labelledby="terms-clause-8" class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="m16 4 4 4L9 19H5v-4L16 4Z"/><path d="m14 6 4 4"/></svg>
                    </span>
                    <h2 id="terms-clause-8" class="text-base font-bold text-slate-950 sm:text-lg">8. Electronic consent</h2>
                </div>
                <p class="mt-3 break-words">
                    When you tick the box and submit the offer page, we record the version of these terms, the date and time, and your internet address.
                    You agree that this record is your electronic signature and shows you read and accepted these terms.
                    You may ask us for a copy of this record.
                </p>
            </section>

            {{-- 9 --}}
            <section aria-labelledby="terms-clause-9" class="rounded-xl border border-cyan-100 bg-cyan-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h4"/></svg>
                    </span>
                    <h2 id="terms-clause-9" class="text-base font-bold text-slate-950 sm:text-lg">9. Changes</h2>
                </div>
                <p class="mt-3 break-words">
                    The terms you accept are the version shown on the offer page when you submit it. If we later publish a new version, it does not change a store credit you have already accepted.
                </p>
            </section>

            {{-- 10 --}}
            <section aria-labelledby="terms-clause-10" class="rounded-xl border border-teal-100 bg-teal-50/40 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-teal-100 text-teal-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8M8 12h5"/></svg>
                    </span>
                    <h2 id="terms-clause-10" class="text-base font-bold text-slate-950 sm:text-lg">10. Complaints and your rights</h2>
                </div>
                <p class="mt-3 break-words">
                    If you have a complaint about your store credit or how we have treated you, tell us through our contact page and we will look into it promptly.
                    If you are not satisfied with our response, you may take your complaint to the Federal Competition and Consumer Protection Commission,
                    and to the Nigeria Data Protection Commission for data protection issues. Nothing in these terms limits any right you have under Nigerian law.
                </p>
            </section>

            {{-- 11 --}}
            <section aria-labelledby="terms-clause-11" class="rounded-xl border border-slate-200 bg-slate-50 p-3 sm:p-5 print:break-inside-avoid">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-200 text-slate-700 print:hidden">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                    </span>
                    <h2 id="terms-clause-11" class="text-base font-bold text-slate-950 sm:text-lg">11. Governing law and contact</h2>
                </div>
                <p class="mt-3 break-words">
                    These terms are governed by the laws of the Federal Republic of Nigeria. For any question about your store credit, contact us through
                    <a href="{{ url('/contact') }}" class="rounded font-semibold text-amber-700 underline decoration-amber-300 underline-offset-2 transition hover:text-amber-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 motion-reduce:transition-none">our contact page</a>.
                </p>
            </section>
        </article>
    </div>
</section>
@endsection