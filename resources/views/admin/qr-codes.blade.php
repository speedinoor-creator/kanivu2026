@extends('layouts.portal', ['portalPage' => 'qr-codes'])

@section('title', 'Printable QR Codes • KANIVU Trust')

@section('content')
<div class="space-y-6">
    <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white rounded-2xl border border-slate-200 p-5">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Printable Campus QR Posters</h1>
            <p class="text-sm text-slate-500">Print and mount these QR posters in the Dining Hall / Office and Medicine Station. Scanning requires staff sign-in.</p>
        </div>
        @can('manage-qr-codes')
            <button onclick="window.print()" type="button" class="px-5 py-2.5 rounded-xl bg-kanivu-700 hover:bg-kanivu-900 text-white text-sm font-bold transition">
                Print / Save QR Posters (PDF)
            </button>
        @endcan
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="print-card bg-white rounded-3xl border-2 border-amber-200 p-8 text-center shadow-xs flex flex-col items-center justify-between">
            <div>
                <img src="{{ asset('images/kanivu-logo.svg') }}" alt="Kanivu Trust Logo" class="h-20 mx-auto mb-3">
                <span class="inline-block px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold uppercase tracking-wider">Dining Hall &amp; Office</span>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-3">Food Sponsorship Calendar</h2>
                <p class="text-sm font-semibold text-kanivu-700 mt-1">അന്നദാനം &amp; ഭക്ഷണ സ്പോൺസർഷിപ്പ് പോർട്ടൽ</p>
            </div>

            <div class="my-6 p-4 bg-white border border-slate-200 rounded-2xl inline-block [&>svg]:w-56 [&>svg]:h-56">
                {!! $foodQrSvg !!}
            </div>

            <div class="space-y-2">
                <p class="text-xs text-slate-600 max-w-xs mx-auto">Scan to add today’s meal sponsor, check upcoming bookings, or view donor reminders.</p>
                <p class="text-xs font-mono text-slate-500 bg-slate-100 px-3 py-1 rounded-lg inline-block">{{ $foodUrl }}</p>
                @can('view-qr-food')
                    <div class="no-print pt-2">
                        <a href="{{ route('qr.food') }}" class="text-xs font-bold text-amber-700 hover:underline">Test /qr/food directly &rarr;</a>
                    </div>
                @endcan
            </div>
        </div>

        <div class="print-card bg-white rounded-3xl border-2 border-emerald-200 p-8 text-center shadow-xs flex flex-col items-center justify-between">
            <div>
                <img src="{{ asset('images/kanivu-logo.svg') }}" alt="Kanivu Trust Logo" class="h-20 mx-auto mb-3">
                <span class="inline-block px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold uppercase tracking-wider">Care Station &amp; Ward</span>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-3">Resident Medicine Tracker</h2>
                <p class="text-sm font-semibold text-kanivu-700 mt-1">മരുന്ന് വിതരണവും സമയക്രമവും (Caretakers)</p>
            </div>

            <div class="my-6 p-4 bg-white border border-slate-200 rounded-2xl inline-block [&>svg]:w-56 [&>svg]:h-56">
                {!! $medsQrSvg !!}
            </div>

            <div class="space-y-2">
                <p class="text-xs text-slate-600 max-w-xs mx-auto">Scan to view medicines due right now, check food relations, and mark doses Given or Skipped.</p>
                <p class="text-xs font-mono text-slate-500 bg-slate-100 px-3 py-1 rounded-lg inline-block">{{ $medsUrl }}</p>
                @can('view-qr-meds')
                    <div class="no-print pt-2">
                        <a href="{{ route('qr.meds') }}" class="text-xs font-bold text-emerald-700 hover:underline">Test /qr/meds directly &rarr;</a>
                    </div>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection

