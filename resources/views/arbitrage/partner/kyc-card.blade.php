@php
    $kyc = \App\Models\ArbitrageKycSubmission::query()->where('user_id', auth()->id())->latest('revision')->first();
    $kycRequired = \App\Support\Arbitrage\ArbitrageKycGate::required();
@endphp
<section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6" id="kyc-status">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Identity verification (KYC)</h2>
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                @if ($kycRequired) Required before you can make a deposit. @else You can verify now so deposits are not delayed later. @endif
            </p>
        </div>
        @if (! $kyc)
            <a href="{{ route('arbitrage.partner.kyc.create') }}" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">Start verification</a>
        @elseif ($kyc->status === 'rejected')
            <a href="{{ route('arbitrage.partner.kyc.create') }}" class="inline-flex min-h-11 items-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">Resubmit</a>
        @endif
    </div>

    @if (! $kyc)
        <p class="mt-3 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">You have not submitted your identity details yet.</p>
    @elseif ($kyc->status === 'submitted')
        <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Waiting for review. Submitted {{ $kyc->submitted_at->diffForHumans() }}.</p>
    @elseif ($kyc->status === 'approved')
        <p class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">
            Approved. BVN ending {{ $kyc->bvn_last_four }}, NIN ending {{ $kyc->nin_last_four }}.
        </p>
    @else
        <p class="mt-3 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-900">
            Not approved. Reason: {{ $kyc->review_reason }} Please correct this and submit again.
        </p>
    @endif
</section>
