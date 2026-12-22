@extends('layouts.portal')

@section('title', 'QR Food Sponsorship Portal • KANIVU Trust')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="bg-gradient-to-r from-amber-600 to-amber-700 text-white rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider bg-white/20 px-2.5 py-1 rounded-full">QR Dining &amp; Office Portal</span>
            <h1 class="text-xl font-extrabold mt-2">Food Sponsorship Quick Entry</h1>
            <p class="text-xs text-amber-100">Selected Date: {{ $selectedDate->format('l, d M Y') }}</p>
        </div>
        <a href="{{ route('food.index') }}" class="px-4 py-2 rounded-xl bg-white text-amber-800 text-xs font-extrabold self-start sm:self-center">
            Full Monthly Calendar &rarr;
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <form method="GET" action="{{ route('qr.food') }}" class="flex items-end gap-3">
            <div class="flex-1">
                <label class="block text-xs font-bold text-slate-600 mb-1">Jump to Date</label>
                <input type="date" name="date" value="{{ $selectedDate->toDateString() }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold">View Date</button>
        </form>

        <div class="mt-4 space-y-2">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Booked Meals on {{ $selectedDate->format('d M Y') }}</h2>
            @forelse ($dateSponsorships as $item)
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md bg-amber-200 text-amber-900 text-[11px] font-extrabold">{{ $item->mealTypeLabel() }}</span>
                            <span class="text-xs font-bold text-slate-500">{{ $item->occasionLabel() }}</span>
                        </div>
                        <p class="font-bold text-slate-900 text-sm mt-1">{{ $item->donor_name }}</p>
                        <p class="text-xs text-slate-600">{{ $item->donor_phone }} @if($item->occasion_person_name) • Honoring: {{ $item->occasion_person_name }} @endif</p>
                        @if ($item->remarks)
                            <p class="text-xs text-slate-500 mt-1 italic">{{ $item->remarks }}</p>
                        @endif
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-extrabold text-slate-900">{{ $item->formatted_amount }}</div>
                        @if ($item->reminder_frequency !== 'none')
                            <span class="text-[10px] font-bold text-kanivu-700">{{ ucfirst($item->reminder_frequency) }} reminder</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 bg-slate-50 rounded-xl p-4">No sponsorships recorded for {{ $selectedDate->format('d M Y') }} yet.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5"
         x-data="{
             bookingType: 'single',
             startDate: '{{ old('sponsorship_date', $selectedDate->toDateString()) }}',
             endDate: '{{ old('end_date', $selectedDate->copy()->endOfMonth()->toDateString()) }}',
             setFullMonth() {
                 const d = this.startDate ? new Date(this.startDate + 'T00:00:00') : new Date();
                 const y = d.getFullYear(), m = d.getMonth();
                 const pad = (n) => String(n).padStart(2, '0');
                 this.startDate = `${y}-${pad(m + 1)}-01`;
                 this.endDate = `${y}-${pad(m + 1)}-${pad(new Date(y, m + 1, 0).getDate())}`;
             }
         }">
        <h2 class="text-base font-extrabold text-slate-900 mb-4">+ Add Food Sponsorship</h2>
        <form method="POST" action="{{ route('food.sponsorships.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Booking Type *</label>
                    <select name="booking_type" x-model="bookingType" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
                        @foreach ($bookingTypes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Meal Slot *</label>
                    <select name="meal_type" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach ($mealTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('meal_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1" x-text="bookingType === 'single' ? 'Date *' : 'Start Date *'">Date *</label>
                    <input type="date" name="sponsorship_date" x-model="startDate" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div x-show="bookingType !== 'single'" x-transition>
                    <label class="block text-xs font-bold text-slate-600 mb-1">End Date *</label>
                    <input type="date" name="end_date" x-model="endDate" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div x-show="bookingType === 'range'" class="flex gap-2">
                <button type="button" @click="setFullMonth()" class="px-3 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold">Select Full Month</button>
            </div>

            <div x-show="bookingType === 'weekly_pattern'" class="bg-kanivu-50/70 border border-kanivu-100 rounded-xl p-3">
                <label class="block text-xs font-bold text-kanivu-800 mb-1">Repeat Every *</label>
                <select name="repeat_weekday" class="w-full rounded-lg border border-kanivu-200 px-3 py-2 text-sm bg-white">
                    @foreach ($weekdays as $dayKey => $dayLabel)
                        <option value="{{ $dayKey }}">Every {{ $dayLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Donor Name *</label>
                    <input type="text" name="donor_name" value="{{ old('donor_name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Phone Number *</label>
                    <input type="text" name="donor_phone" value="{{ old('donor_phone') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Occasion *</label>
                    <select name="occasion" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach ($occasions as $key => $label)
                            <option value="{{ $key }}" @selected(old('occasion') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Honoree / Name</label>
                    <input type="text" name="occasion_person_name" value="{{ old('occasion_person_name') }}" placeholder="Optional" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Amount (₹)</label>
                    <input type="text" name="amount_rupees" value="{{ old('amount_rupees', '3000.00') }}" placeholder="e.g. 3000.00" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Reminder Frequency</label>
                    <select name="reminder_frequency" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach ($frequencies as $key => $label)
                            <option value="{{ $key }}" @selected(old('reminder_frequency', 'yearly') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Next Reminder Date (Optional)</label>
                    <input type="date" name="next_reminder_date" value="{{ old('next_reminder_date') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Remarks</label>
                <textarea name="remarks" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('remarks') }}</textarea>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-sm transition">
                Save Food Sponsorship
            </button>
        </form>
    </div>

    @if ($standbyDonors->isNotEmpty())
        <div class="bg-white rounded-2xl border border-emerald-200 p-5 space-y-3">
            <h2 class="text-sm font-extrabold text-emerald-950 uppercase tracking-wider">On-Call / Standby Sponsors ({{ $standbyDonors->count() }})</h2>
            @foreach ($standbyDonors as $donor)
                <div class="rounded-xl bg-emerald-50/70 border border-emerald-100 p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="text-xs">
                        <p class="font-bold text-slate-900">{{ $donor->donor_name }} • <a href="tel:{{ $donor->donor_phone }}" class="text-kanivu-700 underline">{{ $donor->donor_phone }}</a></p>
                        <p class="text-slate-600">Prefers: {{ $donor->preferredMealLabel() }} @if($donor->notes) • {{ $donor->notes }} @endif</p>
                    </div>
                    <form method="POST" action="{{ route('food.standby.assign', $donor) }}" class="flex items-center gap-2 shrink-0">
                        @csrf
                        <input type="hidden" name="sponsorship_date" value="{{ $selectedDate->toDateString() }}">
                        <input type="hidden" name="meal_type" value="{{ $donor->preferred_meal === 'any' ? 'lunch' : $donor->preferred_meal }}">
                        <input type="hidden" name="amount_rupees" value="3000.00">
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-bold">Assign {{ $selectedDate->format('d M') }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif

    @if ($pendingReminders->isNotEmpty())
        <div class="bg-white rounded-2xl border border-kanivu-200 p-5 space-y-3">
            <h2 class="text-sm font-extrabold text-kanivu-900 uppercase tracking-wider">Pending Donor Reminders ({{ $pendingReminders->count() }})</h2>
            @foreach ($pendingReminders as $rem)
                <div class="rounded-xl bg-kanivu-50 border border-kanivu-100 p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div class="text-xs">
                        <p class="font-bold text-slate-900">{{ $rem->foodSponsorship?->donor_name }} • {{ $rem->foodSponsorship?->donor_phone }}</p>
                        <p class="text-slate-600">Due: {{ $rem->due_date->format('d M Y') }} ({{ ucfirst($rem->frequency) }})</p>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('food.reminders.update', $rem) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="sent">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold">Mark Sent</button>
                        </form>
                        <form method="POST" action="{{ route('food.reminders.update', $rem) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="dismissed">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold">Dismiss</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection

