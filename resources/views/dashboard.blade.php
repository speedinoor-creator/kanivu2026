@extends('layouts.portal', ['portalPage' => 'dashboard'])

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
        @can('manage-dashboard')
            <div class="flex max-w-xl flex-wrap gap-2 md:justify-end">
                @can('view-qr-food')
                    <a href="{{ route('qr.food') }}" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">Open QR Food Portal</a>
                @endcan
                @can('view-qr-meds')
                    <a href="{{ route('qr.meds') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Open QR Meds Portal</a>
                @endcan
                @can('manage-food')
                <a href="{{ route('food.index') }}#book-meal" class="rounded-xl bg-kanivu-50 px-3 py-2 text-xs font-bold text-kanivu-700 hover:bg-kanivu-100">Book a meal</a>
            @endcan
            @can('manage-meds')
                <a href="{{ route('meds.index') }}#add-schedule" class="rounded-xl bg-kanivu-50 px-3 py-2 text-xs font-bold text-kanivu-700 hover:bg-kanivu-100">Add medicine</a>
            @endcan
            @can('manage-accounting')
                <a href="{{ route('accounting.index') }}#record-voucher" class="rounded-xl bg-kanivu-50 px-3 py-2 text-xs font-bold text-kanivu-700 hover:bg-kanivu-100">Record voucher</a>
            @endcan
            @can('manage-cms')
                <a href="{{ route('admin.cms.index') }}?tab=home" class="rounded-xl bg-kanivu-50 px-3 py-2 text-xs font-bold text-kanivu-700 hover:bg-kanivu-100">Edit home page</a>
            @endcan
        </div>
        @endcan
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @can('view-food')
            <a href="{{ route('food.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-amber-300 transition">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Today’s Food Seva</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $todaysMealsCount }}</p>
                <p class="text-xs text-slate-500 mt-1">{{ $pendingRemindersCount }} pending donor reminder(s)</p>
            </a>
        @endcan

        @can('view-meds')
            <a href="{{ route('meds.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-emerald-300 transition">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Resident Care</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $todayDosesGivenCount }} / {{ $todaySchedulesCount }}</p>
                <p class="text-xs text-slate-500 mt-1">Doses given today • {{ $activeResidentsCount }} active residents</p>
            </a>
        @endcan

        @can('view-accounting')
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

        @can('view-cms')
            <a href="{{ route('admin.cms.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-kanivu-300 transition">
                <p class="text-xs font-bold uppercase tracking-wider text-kanivu-700">Website Inquiries</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $openInquiriesCount }}</p>
                <p class="text-xs text-slate-500 mt-1">Open / in-review messages</p>
            </a>
        @endcan
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @can('view-cms')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">Website CMS &amp; Inquiries</h2>
                <p class="text-xs text-slate-600">Website content, photo gallery, announcements and visitor messages.</p>
                <a href="{{ route('admin.cms.index') }}" class="inline-block mt-2 text-xs font-bold text-kanivu-700 hover:underline">Open CMS &rarr;</a>
            </div>
        @endcan
        @can('view-food')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">Food Calendar &amp; Reminders</h2>
                <p class="text-xs text-slate-600">Meal sponsorships, on-call donors and scheduled reminders.</p>
                <a href="{{ route('food.index') }}" class="inline-block mt-2 text-xs font-bold text-amber-700 hover:underline">Open Food Calendar &rarr;</a>
            </div>
        @endcan
        @can('view-meds')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">Medicine Management</h2>
                <p class="text-xs text-slate-600">Resident profiles, medicine schedules and daily dose records.</p>
                <a href="{{ route('meds.index') }}" class="inline-block mt-2 text-xs font-bold text-emerald-700 hover:underline">Open Medicine Board &rarr;</a>
            </div>
        @endcan
        @can('view-accounting')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">Ledger Accounting &amp; Audit</h2>
                <p class="text-xs text-slate-600">Transactions, ledger summaries and printable statements.</p>
                <a href="{{ route('accounting.index') }}" class="inline-block mt-2 text-xs font-bold text-kanivu-700 hover:underline">Open Accounting &rarr;</a>
            </div>
        @endcan
        @can('view-qr-codes')
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-2">
                <h2 class="font-bold text-slate-900">Printable QR Posters</h2>
                <p class="text-xs text-slate-600">Print wall-ready QR posters for the Office / Dining Hall (/qr/food) and Nurse / Caretaker Desk (/qr/meds).</p>
                <a href="{{ route('admin.qr-codes') }}" class="inline-block mt-2 text-xs font-bold text-kanivu-700 hover:underline">View QR Posters &rarr;</a>
            </div>
        @endcan
    </div>

    @unless ($user->canAny(['view-food', 'view-meds', 'view-accounting', 'view-cms', 'view-qr-codes']))
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold text-slate-900">Your portal access</h2>
            <p class="mt-1 text-sm text-slate-600">This role has no dashboard reports. Contact an Administrator if you need additional access.</p>
            @can('view-qr-food')
                <a href="{{ route('qr.food') }}" class="mt-3 block text-sm font-bold text-amber-800">QR Food Portal &rarr;</a>
            @endcan
            @can('view-qr-meds')
                <a href="{{ route('qr.meds') }}" class="mt-3 block text-sm font-bold text-emerald-800">QR Meds Portal &rarr;</a>
            @endcan
        </div>
    @endunless
</div>
@endsection

