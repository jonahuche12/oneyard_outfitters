@extends('layouts.public')

@section('title', 'Join the Oneyard Arbitrage Network')

@section('description', 'Register your interest in the Oneyard Outfitters arbitrage network. Our team will contact you about the next steps.')

@section('content')

{{-- DRAFT COPY: must be approved by the company lawyer before this page is made public. --}}

@unless (config('arbitrage.public_ready'))
<section class="border-b border-amber-200 bg-amber-50">
    <div class="mx-auto max-w-7xl px-4 py-4 text-sm text-amber-900 sm:px-6 lg:px-8">
        <p class="font-semibold">Draft: not yet publicly offered</p>
        <p class="mt-1">Our regulatory documentation (SEC and CAC) is still in progress. This page is a draft and its content may change. Registering interest does not commit you to anything.</p>
    </div>
</section>
@endunless

<section class="overflow-hidden bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
        <div class="max-w-3xl">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-400">Oneyard Partnership Network</p>
            <h1 class="mt-5 text-3xl font-black leading-[1.1] tracking-tight text-white sm:text-5xl">
                Put capital to work in real trade, alongside an operating business.
            </h1>
            <p class="mt-6 text-base leading-7 text-slate-300 sm:text-lg sm:leading-8">
                Oneyard Outfitters trades fabrics, materials and other merchandise through its own stores. Partners place capital with the company, which is deployed across trading, importation and distribution, and share in the results of that activity under written terms. You take part in the Nigerian market without opening, staffing or running a shop yourself.
            </p>
            <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                <a href="#interest" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-bold text-slate-950 transition hover:bg-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 focus:ring-offset-slate-950">
                    Register your interest
                </a>
                <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/30 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-slate-950">
                    Already a partner? Log in
                </a>
            </div>
        </div>
    </div>
</section>

<section class="bg-white">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="max-w-2xl">
            <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Where partner capital is deployed</h2>
            <p class="mt-3 text-sm leading-7 text-slate-600 sm:text-base">Capital is used in the parts of the business where Oneyard already has operations, suppliers and customers.</p>
        </div>
        <div class="mt-8 grid gap-6 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Trading</p>
                <h3 class="mt-2 text-lg font-semibold text-slate-950">Fabrics and other merchandise</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">Buying fabrics, materials and other goods and selling them through Oneyard stores, with stock, sales and cash recorded store by store.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Importation</p>
                <h3 class="mt-2 text-lg font-semibold text-slate-950">Sourcing at the supply end</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">Bringing in goods in larger volumes from suppliers, so that stock can be bought closer to source.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                <p class="text-xs font-bold uppercase tracking-wider text-indigo-700">Distribution</p>
                <h3 class="mt-2 text-lg font-semibold text-slate-950">Wide market access</h3>
                <p class="mt-3 text-sm leading-7 text-slate-600">Moving goods to institutions, retailers and customers through the market access Oneyard has built.</p>
            </div>
        </div>
    </div>
</section>

<section class="bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">How it works</h2>
        <ol class="mt-8 grid gap-6 md:grid-cols-4">
            <li class="rounded-2xl border border-slate-200 bg-white p-6">
                <p class="text-sm font-bold text-indigo-700">1. Register interest</p>
                <p class="mt-3 text-sm leading-7 text-slate-600">Send your full legal name, email address and WhatsApp number using the form below.</p>
            </li>
            <li class="rounded-2xl border border-slate-200 bg-white p-6">
                <p class="text-sm font-bold text-indigo-700">2. We review</p>
                <p class="mt-3 text-sm leading-7 text-slate-600">Our team reviews your request. If it is accepted, we create your partner account and invite you to set a password.</p>
            </li>
            <li class="rounded-2xl border border-slate-200 bg-white p-6">
                <p class="text-sm font-bold text-indigo-700">3. Terms and verification</p>
                <p class="mt-3 text-sm leading-7 text-slate-600">You read and accept the partnership terms and complete identity verification before any deposit.</p>
            </li>
            <li class="rounded-2xl border border-slate-200 bg-white p-6">
                <p class="text-sm font-bold text-indigo-700">4. Fund your account</p>
                <p class="mt-3 text-sm leading-7 text-slate-600">Pay securely through Paystack. Your deposit is recorded as principal once the payment is verified.</p>
            </li>
        </ol>
    </div>
</section>

<section class="bg-white">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="grid gap-10 lg:grid-cols-2">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">How your capital is recorded</h2>
                <ul class="mt-5 list-disc space-y-3 pl-5 text-sm leading-7 text-slate-600">
                    <li>Your capital, including any earnings you reinvest, is recorded as principal in your own account, separate from your earnings balance.</li>
                    <li>You can see your principal and every credit to your account at any time.</li>
                    <li>You can withdraw part or all of your principal by giving notice. The notice period is set out in the partnership terms.</li>
                    <li>The partnership is intended to run for an initial term of five years and may be renewed by agreement of both parties.</li>
                    <li>Oneyard carries the day-to-day running of stores, sourcing and sales, so you do not manage a shop. The business still carries trading risk.</li>
                    <li>Participation carries risk, and no return is promised. Read the terms before you take part.</li>
                </ul>
            </div>
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Openness and oversight</h2>
                <ul class="mt-5 list-disc space-y-3 pl-5 text-sm leading-7 text-slate-600">
                    <li>Every partner has a personal dashboard showing principal, credits and activity.</li>
                    <li>Every partner completes identity verification before depositing.</li>
                    <li>Deposits, approvals and payouts are recorded and reviewed by named staff roles.</li>
                    <li>Our SEC and CAC documentation is in progress. We will say so plainly until it is complete.</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="bg-slate-50">
    <div class="mx-auto max-w-3xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <h2 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">Questions people ask</h2>
        <div class="mt-6 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
            <details class="group p-5">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">How do partners share in the results?</summary>
                <p class="mt-3 text-sm leading-7 text-slate-600">A share of the company's trading results is set aside for partners and divided in proportion to each partner's principal. The exact method is written in the partnership terms. Results depend on how the business trades, so they can be lower in some periods or nil.</p>
            </details>
            <details class="group p-5">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">Can I lose money?</summary>
                <p class="mt-3 text-sm leading-7 text-slate-600">Yes. Trading, importation and distribution carry risk. No return is promised and the terms explain how that risk is handled.</p>
            </details>
            <details class="group p-5">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">Can I withdraw my capital?</summary>
                <p class="mt-3 text-sm leading-7 text-slate-600">Yes, part or all of it, by giving notice. The notice period and process are set out in the terms, and your request is visible in your account.</p>
            </details>
            <details class="group p-5">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">How long does the partnership last?</summary>
                <p class="mt-3 text-sm leading-7 text-slate-600">The partnership contract is intended to run for an initial term of five years. It can be renewed if both parties agree. Withdrawing principal during the term is handled under the notice provisions in the terms.</p>
            </details>
            <details class="group p-5">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">What is the minimum I can deposit?</summary>
                <p class="mt-3 text-sm leading-7 text-slate-600">The current minimum is shown in your partner account before you pay.</p>
            </details>
            <details class="group p-5">
                <summary class="cursor-pointer text-sm font-semibold text-slate-900">Does registering interest commit me?</summary>
                <p class="mt-3 text-sm leading-7 text-slate-600">No. Registering interest does not create an account, a commitment or an obligation on either side.</p>
            </details>
        </div>
    </div>
</section>

<section id="interest" class="bg-slate-50">
    <div class="mx-auto max-w-2xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-2xl font-semibold tracking-tight text-slate-950">Register your interest</h2>
            <p class="mt-2 text-sm leading-7 text-slate-600">We will use these details only to contact you about the arbitrage network.</p>
            <p class="mt-2 text-sm text-slate-600">Already have an arbitrage account? <a href="{{ route('login') }}" class="font-semibold text-indigo-700 underline">Log in here</a>.</p>

            <div id="interest-done" class="mt-6 hidden rounded-xl border border-green-200 bg-green-50 px-4 py-4 text-sm text-green-800" role="status"></div>

            <form id="interest-form" data-interest-form action="{{ route('arbitrage.interest.store') }}" method="POST" class="mt-6 space-y-5" novalidate>
                @csrf

                <div>
                    <label for="interest-name" class="block text-sm font-medium text-slate-900">Full legal name</label>
                    <input id="interest-name" name="full_name" type="text" autocomplete="name" required
                        class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-950 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-200"
                        placeholder="As it appears on your ID">
                    <p class="mt-1 hidden text-xs text-red-600" data-error-for="full_name"></p>
                </div>

                <div>
                    <label for="interest-email" class="block text-sm font-medium text-slate-900">Email address</label>
                    <input id="interest-email" name="email" type="email" autocomplete="email" required
                        class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-950 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-200"
                        placeholder="you@example.com">
                    <p class="mt-1 hidden text-xs text-red-600" data-error-for="email"></p>
                </div>

                <div>
                    <label for="interest-whatsapp" class="block text-sm font-medium text-slate-900">WhatsApp number</label>
                    <input id="interest-whatsapp" name="whatsapp" type="tel" autocomplete="tel" required
                        class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-950 outline-none transition focus:border-amber-500 focus:ring-2 focus:ring-amber-200"
                        placeholder="08012345678 or +2348012345678">
                    <p class="mt-1 hidden text-xs text-red-600" data-error-for="whatsapp"></p>
                </div>

                {{-- Honeypot: hidden from people, filled by bots. --}}
                <div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
                    <label for="interest-website">Leave this field empty</label>
                    <input id="interest-website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                <p class="hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700" data-form-error role="alert"></p>

                <button type="submit"
                    class="inline-flex w-full items-center justify-center rounded-xl bg-slate-950 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-950 focus:ring-offset-2 disabled:opacity-60 sm:w-auto">
                    Register my interest
                </button>
            </form>
        </div>
    </div>
</section>

@endsection
