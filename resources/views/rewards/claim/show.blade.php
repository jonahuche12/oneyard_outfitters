@extends('layouts.public')

@section('content')
<section class="bg-slate-50">
    <div class="mx-auto max-w-md px-4 py-10 sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Thank-you reward</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-950">&#8358;{{ number_format((float) $amount, 0) }} free airtime</h1>
            <p class="mt-2 text-sm text-slate-600">It will be sent to the number we have on record for you: <strong>{{ $maskedPhone }}</strong>.</p>

            <form method="POST" action="{{ route('rewards.claim.store', $token) }}" class="mt-5 space-y-4" data-submit-spinner>
                @csrf
                <fieldset>
                    <legend class="text-sm font-semibold text-slate-800">Choose your network</legend>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        @foreach ($networks as $key => $label)
                            <label class="flex items-center gap-2 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                <input type="radio" name="network" value="{{ $key }}" required @checked(old('network') === $key)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('network') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </fieldset>

                @if (count($products) === 1)
                    <input type="hidden" name="product_type" value="{{ $products[0] }}">
                @else
                    <fieldset>
                        <legend class="text-sm font-semibold text-slate-800">Airtime or data</legend>
                        @foreach ($products as $product)
                            <label class="mt-2 flex items-center gap-2 text-sm"><input type="radio" name="product_type" value="{{ $product }}" required> {{ ucfirst($product) }}</label>
                        @endforeach
                    </fieldset>
                @endif
                @error('product_type') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                <button type="submit" data-loading-text="Claiming..."
                        class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-slate-950 px-5 py-3 text-sm font-bold text-white hover:bg-slate-800">
                    Claim reward
                </button>
                <p class="text-xs text-slate-500">This link works once. The reward goes only to the number shown above.</p>
            </form>
        </div>
    </div>
</section>
@endsection
