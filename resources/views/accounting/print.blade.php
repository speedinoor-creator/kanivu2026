<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Audit Statement • KANIVU Charitable Trust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/kanivu-mark.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 antialiased p-4 sm:p-8">
    <div class="no-print max-w-5xl mx-auto mb-4 flex items-center justify-between bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-xs">
        <a href="{{ route('accounting.index', array_merge(array_filter($filters), ['tab' => 'reports'])) }}" class="text-xs font-bold text-slate-600 hover:text-kanivu-700">&larr; Back to Accounting</a>
        <div class="flex gap-2">
            <button onclick="window.print()" type="button" class="px-4 py-2 rounded-lg bg-kanivu-700 text-white text-xs font-bold">
                Print / Save as PDF
            </button>
        </div>
    </div>

    <div class="max-w-5xl mx-auto bg-white border border-slate-200 rounded-2xl p-6 sm:p-10 shadow-xs print:border-0 print:shadow-none print:p-0">
        <!-- Audit Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b-2 border-kanivu-700 pb-5 mb-6 gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/kanivu-logo.svg') }}" alt="Kanivu Charitable Trust Logo" class="h-20 w-auto">
            </div>
            <div class="sm:text-right text-xs text-slate-600 space-y-0.5">
                <p class="text-base font-extrabold text-slate-900 uppercase">Income &amp; Expenditure Audit Statement</p>
                <p>Period: <span class="font-bold text-slate-900">{{ $filters['from'] ?: 'Beginning' }}</span> to <span class="font-bold text-slate-900">{{ $filters['to'] ?: 'Today' }}</span></p>
                <p>Scope: <span class="font-bold">{{ $selectedLedger ? $selectedLedger->name . ' (' . $selectedLedger->code . ')' : 'All Trust Ledgers' }}</span></p>
                <p>Generated: {{ now()->format('d M Y, h:i A') }} IST</p>
            </div>
        </div>

        <!-- Totals Strip -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="border border-slate-200 rounded-xl p-3">
                <p class="text-[11px] font-bold uppercase text-slate-500">Total Receipts (Credit)</p>
                <p class="text-lg font-extrabold text-emerald-800">{{ \App\Support\Money::format($totals['credit_paise']) }}</p>
            </div>
            <div class="border border-slate-200 rounded-xl p-3">
                <p class="text-[11px] font-bold uppercase text-slate-500">Total Payments (Debit)</p>
                <p class="text-lg font-extrabold text-rose-800">{{ \App\Support\Money::format($totals['debit_paise']) }}</p>
            </div>
            <div class="border border-slate-200 rounded-xl p-3">
                <p class="text-[11px] font-bold uppercase text-slate-500">Net Balance</p>
                <p class="text-lg font-extrabold text-slate-900">{{ \App\Support\Money::format($totals['net_paise']) }}</p>
            </div>
        </div>

        <!-- Ledger-Wise Summary -->
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">1. Ledger-Wise Summary</h2>
        <table class="w-full text-xs border border-slate-300 mb-8">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="border border-slate-300 px-3 py-2 text-left">Code</th>
                    <th class="border border-slate-300 px-3 py-2 text-left">Ledger Account</th>
                    <th class="border border-slate-300 px-3 py-2 text-right">Vouchers</th>
                    <th class="border border-slate-300 px-3 py-2 text-right">Credit (₹)</th>
                    <th class="border border-slate-300 px-3 py-2 text-right">Debit (₹)</th>
                    <th class="border border-slate-300 px-3 py-2 text-right">Net Balance (₹)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ledgerSummaries as $row)
                    <tr>
                        <td class="border border-slate-300 px-3 py-2 font-mono font-bold">{{ $row['ledger']->code }}</td>
                        <td class="border border-slate-300 px-3 py-2 font-semibold">{{ $row['ledger']->name }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right">{{ $row['tx_count'] }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right">{{ $row['credit_formatted'] }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right">{{ $row['debit_formatted'] }}</td>
                        <td class="border border-slate-300 px-3 py-2 text-right font-bold">{{ $row['net_formatted'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Detailed Transactions -->
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">2. Itemized Voucher Statement</h2>
        <table class="w-full text-xs border border-slate-300 mb-10">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Date</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Voucher</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Ledger</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Party &amp; Narration</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Mode / Ref</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-right">Credit (₹)</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-right">Debit (₹)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $tx)
                    <tr>
                        <td class="border border-slate-300 px-2.5 py-1.5 whitespace-nowrap">{{ $tx->transaction_date->format('d-m-Y') }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 font-mono whitespace-nowrap">{{ $tx->voucher_number }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $tx->ledger?->name }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">
                            @if ($tx->party_name)<span class="font-semibold">{{ $tx->party_name }} — </span>@endif
                            {{ $tx->description }}
                        </td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $tx->paymentModeLabel() }} {{ $tx->reference_number ? '(' . $tx->reference_number . ')' : '' }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 text-right">{{ $tx->entry_type === 'credit' ? $tx->formatted_amount : '' }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 text-right">{{ $tx->entry_type === 'debit' ? $tx->formatted_amount : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="border border-slate-300 px-3 py-6 text-center text-slate-500">No vouchers found in this period.</td></tr>
                @endforelse
            </tbody>
            <tfoot class="bg-slate-50 font-bold">
                <tr>
                    <td colspan="5" class="border border-slate-300 px-2.5 py-2 text-right">TOTALS</td>
                    <td class="border border-slate-300 px-2.5 py-2 text-right">{{ \App\Support\Money::format($totals['credit_paise']) }}</td>
                    <td class="border border-slate-300 px-2.5 py-2 text-right">{{ \App\Support\Money::format($totals['debit_paise']) }}</td>
                </tr>
            </tfoot>
        </table>

        <!-- Signatures for CA / Auditor -->
        <div class="grid grid-cols-3 gap-8 pt-10 text-center text-xs text-slate-600">
            <div>
                <div class="border-t border-slate-400 pt-2 font-bold text-slate-800">Prepared By (Accountant)</div>
            </div>
            <div>
                <div class="border-t border-slate-400 pt-2 font-bold text-slate-800">Secretary / Managing Trustee</div>
            </div>
            <div>
                <div class="border-t border-slate-400 pt-2 font-bold text-slate-800">Statutory Auditor (CA Seal)</div>
            </div>
        </div>
    </div>
</body>
</html>

