@extends('layouts.portal', ['portalPage' => 'accounting'])

@section('title', 'Ledger Accounting & Audit • KANIVU Trust')

@section('content')
@php
    $queryParams = array_filter($filters, fn ($v) => $v !== null && $v !== '');
    $reportQueryParams = array_merge($queryParams, ['tab' => 'reports']);
    $requestedTab = request()->query('tab', 'ledger');
    $activeTab = in_array($requestedTab, ['ledger', 'transactions', 'reports'], true) ? $requestedTab : 'ledger';
@endphp
<div id="accounting-tabs" class="space-y-6" data-active-tab="{{ $activeTab }}">
    <!-- Top Header -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Ledger-Based Accounting &amp; Audit Statements</h1>
            <p class="text-sm text-slate-500">All amounts are stored in integer paise (`amount_paise`) for 100% precision.</p>
        </div>
    </div>

    <!-- 3 Accounting Tabs -->
    <div class="bg-white rounded-2xl border border-slate-200 p-2">
        <nav class="grid grid-cols-3 gap-1" aria-label="Accounting sections">
            <button type="button" data-accounting-tab="ledger" aria-controls="accounting-panel-ledger" class="accounting-tab rounded-xl px-3 py-2.5 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                Ledger
            </button>
            <button type="button" data-accounting-tab="transactions" aria-controls="accounting-panel-transactions" class="accounting-tab rounded-xl px-3 py-2.5 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                Transactions
            </button>
            <button type="button" data-accounting-tab="reports" aria-controls="accounting-panel-reports" class="accounting-tab rounded-xl px-3 py-2.5 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50">
                Reports
            </button>
        </nav>
    </div>

    <!-- Ledger Tab -->
    <section id="accounting-panel-ledger" data-accounting-panel="ledger" class="accounting-panel space-y-6">
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            @can('manage-accounting')
            <div class="xl:col-span-4">
                <div id="create-ledger" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-5">
                    <h2 class="font-extrabold text-slate-900 mb-3">+ Create Ledger Account</h2>
                    <form method="POST" action="{{ route('accounting.ledgers.store') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="tab" value="ledger">
                        <div class="grid grid-cols-3 gap-2">
                            <div class="col-span-2">
                                <label class="block text-xs font-bold text-slate-600 mb-1">Ledger Name *</label>
                                <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-600 mb-1">Code *</label>
                                <input type="text" name="code" value="{{ old('code') }}" placeholder="BLDG" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Type *</label>
                            <select name="type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach ($ledgerTypes as $k => $label)
                                    <option value="{{ $k }}" @selected(old('type') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Description</label>
                            <input type="text" name="description" value="{{ old('description') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Add Ledger</button>
                    </form>
                </div>
            </div>
            @endcan

            <div class="{{ auth()->user()->can('manage-accounting') ? 'xl:col-span-8' : 'xl:col-span-12' }} bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-extrabold text-slate-900">Ledger Accounts &amp; Summary Balances</h2>
                    <span class="text-xs font-semibold text-slate-500">{{ $ledgerSummaries->count() }} accounts</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Code &amp; Ledger</th>
                                <th class="px-4 py-3 text-right">Entries</th>
                                <th class="px-4 py-3 text-right">Credit (Income)</th>
                                <th class="px-4 py-3 text-right">Debit (Expense)</th>
                                <th class="px-4 py-3 text-right">Net Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($ledgerSummaries as $row)
                                <tr>
                                    <td class="px-4 py-3 align-top">
                                        <div class="text-xs font-mono font-bold text-slate-700">{{ $row['ledger']->code }}</div>
                                        <div class="font-bold text-slate-900">{{ $row['ledger']->name }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top text-right text-slate-600">{{ $row['tx_count'] }}</td>
                                    <td class="px-4 py-3 align-top text-right font-semibold text-emerald-700">{{ $row['credit_formatted'] }}</td>
                                    <td class="px-4 py-3 align-top text-right font-semibold text-rose-700">{{ $row['debit_formatted'] }}</td>
                                    <td class="px-4 py-3 align-top text-right font-extrabold text-slate-900">{{ $row['net_formatted'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No ledger accounts found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Transactions Tab -->
    <section id="accounting-panel-transactions" data-accounting-panel="transactions" class="accounting-panel">
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            @can('manage-accounting')
            <div class="xl:col-span-4">
                <div id="record-voucher" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="font-extrabold text-slate-900 mb-3">+ Record Transaction Voucher</h2>
                <form method="POST" action="{{ route('accounting.transactions.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="tab" value="transactions">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Ledger *</label>
                        <select name="ledger_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($ledgers as $l)
                                <option value="{{ $l->id }}" @selected(old('ledger_id') == $l->id)>{{ $l->code }} — {{ $l->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Date *</label>
                            <input type="date" name="transaction_date" value="{{ old('transaction_date', today()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Entry Type *</label>
                            <select name="entry_type" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach ($entryTypes as $k => $label)
                                    <option value="{{ $k }}" @selected(old('entry_type') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Amount (₹) *</label>
                            <input type="text" name="amount_rupees" value="{{ old('amount_rupees') }}" placeholder="e.g. 2500.50" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Payment Mode *</label>
                            <select name="payment_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach ($paymentModes as $k => $label)
                                    <option value="{{ $k }}" @selected(old('payment_mode') === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Ref / UPI / Cheque No</label>
                            <input type="text" name="reference_number" value="{{ old('reference_number') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Voucher No (Auto if blank)</label>
                            <input type="text" name="voucher_number" value="{{ old('voucher_number') }}" placeholder="KNV-2026-..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Party / Donor / Vendor</label>
                        <input type="text" name="party_name" value="{{ old('party_name') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Description / Narration *</label>
                        <textarea name="description" rows="2" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-kanivu-700 hover:bg-kanivu-900 text-white text-sm font-bold">Record Transaction</button>
                </form>
            </div>
            </div>
            @endcan

            <div class="{{ auth()->user()->can('manage-accounting') ? 'xl:col-span-8' : 'xl:col-span-12' }} bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-extrabold text-slate-900">Transaction Voucher Register</h2>
                <span class="text-xs font-semibold text-slate-500">{{ $transactions->count() }} entries</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Date &amp; Voucher</th>
                            <th class="px-4 py-3">Ledger &amp; Narration</th>
                            <th class="px-4 py-3">Mode / Ref</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            @can('manage-accounting')
                                <th class="px-4 py-3 text-right">Action</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($transactions as $tx)
                            <tr>
                                <td class="px-4 py-3 align-top">
                                    <div class="font-bold text-slate-900">{{ $tx->transaction_date->format('d M Y') }}</div>
                                    <div class="text-[11px] font-mono text-slate-500">{{ $tx->voucher_number }}</div>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <div class="text-xs font-bold text-kanivu-700">{{ $tx->ledger?->name }}</div>
                                    <div class="text-slate-800">{{ $tx->description }}</div>
                                    @if ($tx->party_name)
                                        <div class="text-xs text-slate-500">Party: {{ $tx->party_name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-xs">
                                    <span class="font-semibold text-slate-700">{{ $tx->paymentModeLabel() }}</span>
                                    @if ($tx->reference_number)
                                        <div class="text-slate-500 font-mono">{{ $tx->reference_number }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-top text-right">
                                    <span class="font-extrabold {{ $tx->entry_type === 'credit' ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $tx->entry_type === 'credit' ? '+' : '-' }} {{ $tx->formatted_amount }}
                                    </span>
                                    <div class="text-[10px] font-bold uppercase text-slate-400">{{ $tx->entry_type }}</div>
                                </td>
                                @can('manage-accounting')
                                    <td class="px-4 py-3 align-top text-right">
                                        <form method="POST" action="{{ route('accounting.transactions.destroy', $tx) }}" onsubmit="return confirm('Delete voucher {{ $tx->voucher_number }}?')">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="tab" value="transactions">
                                            <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Delete</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @empty
                            <tr><td colspan="{{ auth()->user()->can('manage-accounting') ? 5 : 4 }}" class="px-4 py-10 text-center text-slate-500">No transactions match the selected filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        </div>
    </section>

    <!-- Reports Tab -->
    <section id="accounting-panel-reports" data-accounting-panel="reports" class="accounting-panel space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h2 class="font-extrabold text-slate-900">Statement Reports</h2>
                <p class="text-sm text-slate-500">Filter vouchers, export the statement, or open a print-ready audit report.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a data-csv href="{{ route('accounting.export', $reportQueryParams) }}" class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">
                    Export CSV Statement
                </a>
                <a href="{{ route('accounting.print', $reportQueryParams) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-kanivu-700 hover:bg-kanivu-900 text-white text-xs font-bold">
                    Print / Save as PDF Audit Report
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('accounting.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <input type="hidden" name="tab" value="reports">
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">From Date</label>
                <input type="date" name="from" value="{{ $filters['from'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">To Date</label>
                <input type="date" name="to" value="{{ $filters['to'] }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Ledger</label>
                <select name="ledger_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">All Ledgers</option>
                    @foreach ($ledgers as $l)
                        <option value="{{ $l->id }}" @selected((string)$filters['ledger_id'] === (string)$l->id)>{{ $l->code }} — {{ $l->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Entry Type</label>
                <select name="entry_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">Credit &amp; Debit</option>
                    @foreach ($entryTypes as $k => $label)
                        <option value="{{ $k }}" @selected($filters['entry_type'] === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Payment Mode</label>
                <select name="payment_mode" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">All Modes</option>
                    @foreach ($paymentModes as $k => $label)
                        <option value="{{ $k }}" @selected($filters['payment_mode'] === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold">Filter</button>
                <a href="{{ route('accounting.index', ['tab' => 'reports']) }}" class="px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-600">Reset</a>
            </div>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-emerald-200 p-5">
                <p class="text-xs font-bold uppercase text-emerald-700">Total Credit (Income)</p>
                <p class="text-2xl font-extrabold text-emerald-800 mt-1">{{ \App\Support\Money::format($totals['credit_paise']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-rose-200 p-5">
                <p class="text-xs font-bold uppercase text-rose-700">Total Debit (Expenses)</p>
                <p class="text-2xl font-extrabold text-rose-800 mt-1">{{ \App\Support\Money::format($totals['debit_paise']) }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-kanivu-200 p-5">
                <p class="text-xs font-bold uppercase text-kanivu-700">Net Surplus / (Deficit)</p>
                <p class="text-2xl font-extrabold text-kanivu-900 mt-1">{{ \App\Support\Money::format($totals['net_paise']) }}</p>
                <p class="text-xs text-slate-500 mt-0.5">{{ $totals['count'] }} voucher(s) in selected period</p>
            </div>
        </div>
    </section>
</div>

<script>
    (() => {
        const root = document.getElementById('accounting-tabs');
        if (!root) return;

        const validTabs = ['ledger', 'transactions', 'reports'];
        const url = new URL(window.location.href);
        const hashTab = window.location.hash.replace('#', '');
        const requestedTab = url.searchParams.get('tab') || hashTab || root.dataset.activeTab || 'ledger';
        let activeTab = validTabs.includes(requestedTab) ? requestedTab : 'ledger';

        const setActiveTab = (tab, updateUrl = true) => {
            if (!validTabs.includes(tab)) tab = 'ledger';
            activeTab = tab;
            root.dataset.activeTab = tab;

            root.querySelectorAll('[data-accounting-tab]').forEach((button) => {
                const selected = button.dataset.accountingTab === tab;
                button.classList.toggle('bg-slate-900', selected);
                button.classList.toggle('text-white', selected);
                button.classList.toggle('shadow-sm', selected);
                button.setAttribute('aria-selected', selected ? 'true' : 'false');
            });

            root.querySelectorAll('[data-accounting-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.accountingPanel !== tab;
            });

            if (updateUrl) {
                const nextUrl = new URL(window.location.href);
                nextUrl.searchParams.set('tab', tab);
                nextUrl.hash = tab;
                window.history.replaceState({}, '', nextUrl);
            }
        };

        root.querySelectorAll('[data-accounting-tab]').forEach((button) => {
            button.addEventListener('click', () => setActiveTab(button.dataset.accountingTab));
        });

        setActiveTab(activeTab, true);
        window.addEventListener('hashchange', () => {
            const tab = window.location.hash.replace('#', '');
            if (validTabs.includes(tab)) setActiveTab(tab, false);
        });
    })();
</script>
@endsection

