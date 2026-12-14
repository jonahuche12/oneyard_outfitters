@extends('layouts.public')

@section('content')
<section class="bg-slate-50">
    <div class="mx-auto max-w-md px-4 py-16 text-center sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <h1 class="text-2xl font-bold text-slate-950">Reward claimed</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">
                &#8358;{{ number_format((float) $amount, 0) }} {{ $network }} airtime will be sent to {{ $maskedPhone }} shortly.
            </p>
        </div>
    </div>
</section>
@endsection
