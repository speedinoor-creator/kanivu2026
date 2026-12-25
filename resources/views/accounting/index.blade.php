@extends('layouts.portal', ['portalPage' => 'accounting'])

@section('title', 'Ledger Accounting & Audit • KANIVU Trust')

@section('content')
@php
    $queryParams = array_filter($filters, fn ($v) => $v !== null && $v !== '');
@endphp
<div class="space-y-6">
    <!-- Top Header & Export / Print Actions -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Ledger-Based Accounting &amp; Audit Statements</h1>
            <p class="text-sm text-slate-500">All amounts are stored in integer paise (`amount_paise`) for 100% precision.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a data-csv href="{{ route('accounting.export', $queryParams) }}" class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">
                Export CSV Statement
            </a>
            <a href="{{ route('accounting.print', $queryParams) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-kanivu-700 hover:bg-kanivu-900 text-white text-xs font-bold">
                Print / Save as PDF Audit Report
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('accounting.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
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
            <a href="{{ route('accounting.index') }}" class="px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-600">Reset</a>
        </div>
    </form>

    <!-- Overall Statement Summary Cards -->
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

    <!-- Ledger-Wise Summary Table -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-extrabold text-slate-900">Ledger-Wise Summary</h2>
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
                    @foreach ($ledgerSummaries as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="text-xs font-mono font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700 mr-2">{{ $row['ledger']->code }}</span>
                                <span class="font-bold text-slate-900">{{ $row['ledger']->name }}</span>
                            </td>
                            <td class="px-4 py-3 text-right text-slate-600">{{ $row['tx_count'] }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-emerald-700">{{ $row['credit_formatted'] }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-700">{{ $row['debit_formatted'] }}</td>
                            <td class="px-4 py-3 text-right font-extrabold text-slate-900">{{ $row['net_formatted'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    @can('manage-accounting')
        <!-- Left: Record Transaction + Create Ledger -->
        <div class="xl:col-span-4 space-y-6">
            <div id="record-voucher" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="font-extrabold text-slate-900 mb-3">+ Record Transaction Voucher</h2>
                <form method="POST" action="{{ route('accounting.transactions.store') }}" class="space-y-3">
                    @csrf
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

            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="font-extrabold text-slate-900 mb-3">+ Create Ledger Account</h2>
                <form method="POST" action="{{ route('accounting.ledgers.store') }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-3 gap-2">
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-slate-600 mb-1">Ledger Name *</label>
                            <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Code *</label>
                            <input type="text" name="code" placeholder="BLDG" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Type *</label>
                        <select name="type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($ledgerTypes as $k => $label)
                                <option value="{{ $k }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Description</label>
                        <input type="text" name="description" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Add Ledger</button>
                </form>
            </div>
        </div>
    @endcan

        <!-- Right: Transaction Register -->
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
</div>
@endsection

