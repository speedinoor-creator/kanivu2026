@extends('layouts.portal')

@section('title', 'Operations Dashboard • KANIVU Trust')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/kanivu-mark.svg') }}" alt="Kanivu Mark" class="h-14 w-14">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Welcome, {{ $user->name }}</h1>
                <p class="text-sm text-slate-500">
                    Roles: <span class="font-bold text-kanivu-700">{{ $user->roleLabel() }}</span>
                    • {{ now()->format('l, d M Y • h:i A') }} (IST)
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('manage-food')
                <a href="{{ route('qr.food') }}" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">Open QR Food Portal</a>
            @endcan
            @can('manage-meds')
                <a href="{{ route('qr.meds') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Open QR Meds Portal</a>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @can('manage-food')
            <a href="{{ route('food.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-amber-300 transition">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Today’s Food Seva</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $todaysMealsCount }}</p>
                <p class="text-xs text-slate-500 mt-1">{{ $pendingRemindersCount }} pending donor reminder(s)</p>
            </a>
        @endcan

        @can('manage-meds')
            <a href="{{ route('qr.meds') }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-emerald-300 transition">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Resident Care</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $todayDosesGivenCount }} / {{ $todaySchedulesCount }}</p>
                <p class="text-xs text-slate-500 mt-1">Doses given today • {{ $activeResidentsCount }} active residents</p>
            </a>
        @endcan

        @can('manage-accounting')
            <a href="{{ route('accounting.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-kanivu-300 transition">
                <p class="text-xs font-bold uppercase tracking-wider text-kanivu-700">This Month Income</p>
                <p class="text-2xl font-extrabold text-emerald-700 mt-2">{{ $monthCreditFormatted }}</p>
                <p class="text-xs text-slate-500 mt-1">Expenses: {{ $monthDebitFormatted }}</p>
            </a>
            <a href="{{ route('accounting.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-kanivu-300 transition">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Net Monthly Balance</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-2">{{ $monthNetFormatted }}</p>
                <p class="text-xs text-slate-500 mt-1">Audit statements &amp; CSV ready</p>
            </a>
        @endcan

        @can('manage-cms')
            <a href="{{ route('admin.cms.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-kanivu-300 transition">
                <p class="text-xs font-bold uppercase tracking-wider text-kanivu-700">Website Inquiries</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $openInquiriesCount }}</p>
                <p class="text-xs text-slate-500 mt-1">Open / in-review messages</p>
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @can('manage-cms')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">1. Website CMS &amp; Inquiries</h2>
                <p class="text-xs text-slate-600">Edit the 5 public pages, post campus announcements, upload gallery photos, and resolve inquiries.</p>
                <a href="{{ route('admin.cms.index') }}" class="inline-block mt-2 text-xs font-bold text-kanivu-700 hover:underline">Manage CMS &rarr;</a>
            </div>
        @endcan
        @can('manage-food')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">2. Food Calendar &amp; Reminders</h2>
                <p class="text-xs text-slate-600">Schedule daily/meal sponsorships, scan dining QR, and process weekly/monthly/yearly donor reminders.</p>
                <a href="{{ route('food.index') }}" class="inline-block mt-2 text-xs font-bold text-amber-700 hover:underline">Open Food Calendar &rarr;</a>
            </div>
        @endcan
        @can('manage-meds')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">3. Medicine Management</h2>
                <p class="text-xs text-slate-600">View live due medicines, record Given/Skipped doses with timestamps, and maintain resident schedules.</p>
                <a href="{{ route('meds.index') }}" class="inline-block mt-2 text-xs font-bold text-emerald-700 hover:underline">Open Medicine Board &rarr;</a>
            </div>
        @endcan
        @can('manage-accounting')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">4. Ledger Accounting &amp; Audit</h2>
                <p class="text-xs text-slate-600">Record credit/debit vouchers in exact paise, filter ledger summaries, export CSV, and print CA audit reports.</p>
                <a href="{{ route('accounting.index') }}" class="inline-block mt-2 text-xs font-bold text-kanivu-700 hover:underline">Open Accounting &rarr;</a>
            </div>
        @endcan
        @can('view-qr-codes')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">Printable QR Posters</h2>
                <p class="text-xs text-slate-600">Print wall-ready QR posters for the Office / Dining Hall (/qr/food) and Nurse / Caretaker Desk (/qr/meds).</p>
                <a href="{{ route('admin.qr-codes') }}" class="inline-block mt-2 text-xs font-bold text-kanivu-700 hover:underline">View &amp; Print QRs &rarr;</a>
            </div>
        @endcan
    </div>
</div>
@endsection

