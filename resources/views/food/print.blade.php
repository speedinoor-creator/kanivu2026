<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Food Sponsorships &amp; Reminders ({{ $currentMonth->format('F Y') }}) • KANIVU Trust</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/kanivu-mark.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-900 antialiased p-4 sm:p-8">
    <div class="no-print max-w-5xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-2 bg-white border border-slate-200 rounded-xl px-4 py-3 shadow-xs">
        <a href="{{ route('food.index', ['month' => $currentMonth->format('Y-m')]) }}" class="text-xs font-bold text-slate-600 hover:text-kanivu-700">&larr; Back to Food &amp; Reminders</a>
        <div class="flex gap-2">
            <a data-csv href="{{ route('food.export', ['month' => $currentMonth->format('Y-m')]) }}" class="px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">
                Export Excel (CSV)
            </a>
            <button onclick="window.print()" type="button" class="px-4 py-2 rounded-lg bg-kanivu-700 hover:bg-kanivu-900 text-white text-xs font-bold">
                Print / Save as PDF
            </button>
        </div>
    </div>

    <div class="max-w-5xl mx-auto bg-white border border-slate-200 rounded-2xl p-6 sm:p-10 shadow-xs print:border-0 print:shadow-none print:p-0">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b-2 border-kanivu-700 pb-5 mb-6 gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/kanivu-logo.svg') }}" alt="Kanivu Charitable Trust Logo" class="h-20 w-auto">
            </div>
            <div class="sm:text-right text-xs text-slate-600 space-y-0.5">
                <p class="text-base font-extrabold text-slate-900 uppercase">Food Sponsorship &amp; Donor Reminder Report</p>
                <p>Month: <span class="font-bold text-slate-900">{{ $currentMonth->format('F Y') }}</span></p>
                <p>Generated: {{ now()->format('d M Y, h:i A') }} IST</p>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="border border-slate-200 rounded-xl p-3">
                <p class="text-[11px] font-bold uppercase text-slate-500">Active Sponsorships</p>
                <p class="text-lg font-extrabold text-slate-900">{{ $activeCount }}</p>
                @if ($cancelledCount > 0)
                    <p class="text-[10px] text-slate-500">{{ $cancelledCount }} cancelled excluded</p>
                @endif
            </div>
            <div class="border border-slate-200 rounded-xl p-3">
                <p class="text-[11px] font-bold uppercase text-slate-500">Total Amount (Active)</p>
                <p class="text-lg font-extrabold text-emerald-800">{{ \App\Support\Money::format($totalPaise) }}</p>
            </div>
            <div class="border border-slate-200 rounded-xl p-3">
                <p class="text-[11px] font-bold uppercase text-slate-500">Pending Donor Reminders</p>
                <p class="text-lg font-extrabold text-amber-700">{{ $pendingReminders->count() }}</p>
            </div>
        </div>

        <!-- Table 1: Monthly Food Sponsorships -->
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">1. Sponsorships in {{ $currentMonth->format('F Y') }}</h2>
        <table class="w-full text-xs border border-slate-300 mb-8">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Date</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Meal Slot</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Donor &amp; Phone</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Occasion / Honoree</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Reminder</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Remarks</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-right">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sponsorships as $sp)
                    <tr class="{{ $sp->status === 'cancelled' ? 'line-through text-slate-400' : '' }}">
                        <td class="border border-slate-300 px-2.5 py-1.5 whitespace-nowrap">{{ $sp->sponsorship_date->format('d-m-Y') }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $sp->mealTypeLabel() }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">
                            <div class="font-semibold">{{ $sp->donor_name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $sp->donor_phone }}</div>
                        </td>
                        <td class="border border-slate-300 px-2.5 py-1.5">
                            <div>{{ $sp->occasionLabel() }}</div>
                            @if ($sp->occasion_person_name)
                                <div class="text-[11px] text-slate-500">{{ $sp->occasion_person_name }}</div>
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2.5 py-1.5 whitespace-nowrap">
                            <div>{{ $sp->reminderScheduleLabel() }}</div>
                            @if ($sp->next_reminder_date)
                                <div class="text-[10px] text-slate-500">Next: {{ $sp->next_reminder_date->format('d-m-Y') }}</div>
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $sp->remarks ?: '—' }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 text-right whitespace-nowrap font-semibold">{{ $sp->formatted_amount }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="border border-slate-300 px-3 py-6 text-center text-slate-500">No sponsorships recorded for {{ $currentMonth->format('F Y') }}.</td></tr>
                @endforelse
            </tbody>
            <tfoot class="bg-slate-50 font-bold">
                <tr>
                    <td colspan="6" class="border border-slate-300 px-2.5 py-2 text-right">TOTAL (ACTIVE)</td>
                    <td class="border border-slate-300 px-2.5 py-2 text-right">{{ \App\Support\Money::format($totalPaise) }}</td>
                </tr>
            </tfoot>
        </table>

        <!-- Table 2: Pending Donor Reminders -->
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">2. Pending Donor Reminders</h2>
        <table class="w-full text-xs border border-slate-300 mb-10">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Due Date</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Frequency</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Donor Name</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Phone</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Meal Slot</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pendingReminders as $rem)
                    <tr>
                        <td class="border border-slate-300 px-2.5 py-1.5 whitespace-nowrap">{{ $rem->due_date->format('d-m-Y') }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $rem->foodSponsorship?->reminderScheduleLabel() ?? $rem->frequency }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 font-semibold">{{ $rem->foodSponsorship?->donor_name }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 whitespace-nowrap">{{ $rem->foodSponsorship?->donor_phone }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $rem->foodSponsorship?->mealTypeLabel() }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $rem->notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="border border-slate-300 px-3 py-5 text-center text-slate-500">No pending donor reminders right now.</td></tr>
                @endforelse
            </tbody>
        </table>

        <!-- Table 3: On-Call / Standby Sponsors -->
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-2">3. On-Call / Standby Sponsors</h2>
        <table class="w-full text-xs border border-slate-300 mb-10">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Donor Name</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Phone</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Preferred Meal</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Last Called</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Last Sponsored</th>
                    <th class="border border-slate-300 px-2.5 py-2 text-left">Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($standbyDonors as $donor)
                    <tr>
                        <td class="border border-slate-300 px-2.5 py-1.5 font-semibold">{{ $donor->donor_name }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 whitespace-nowrap">{{ $donor->donor_phone }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $donor->preferredMealLabel() }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 whitespace-nowrap">{{ $donor->last_called_date?->format('d-m-Y') ?? '—' }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 whitespace-nowrap">{{ $donor->last_sponsored_date?->format('d-m-Y') ?? '—' }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5">{{ $donor->notes ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="border border-slate-300 px-3 py-5 text-center text-slate-500">No active standby sponsors listed.</td></tr>
                @endforelse
            </tbody>
        </table>

        <!-- Signatures -->
        <div class="grid grid-cols-2 gap-12 pt-10 text-center text-xs text-slate-600">
            <div>
                <div class="border-t border-slate-400 pt-2 font-bold text-slate-800">Prepared By (Trust Office)</div>
            </div>
            <div>
                <div class="border-t border-slate-400 pt-2 font-bold text-slate-800">Secretary / Managing Trustee</div>
            </div>
        </div>
    </div>
</body>
</html>

