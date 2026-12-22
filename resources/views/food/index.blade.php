@extends('layouts.portal')

@section('title', 'Food Sponsorship Calendar & Reminders • KANIVU Trust')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Food Sponsorship Calendar &amp; Donor Reminders</h1>
            <p class="text-sm text-slate-500">Manage daily Annadanam slots and weekly/monthly/yearly donor follow-ups.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('food.index', ['month' => $prevMonth]) }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold hover:bg-slate-50">&larr; Prev</a>
            <span class="px-4 py-2 rounded-xl bg-kanivu-50 text-kanivu-800 text-xs font-extrabold">{{ $currentMonth->format('F Y') }}</span>
            <a href="{{ route('food.index', ['month' => $nextMonth]) }}" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold hover:bg-slate-50">Next &rarr;</a>
            <a href="{{ route('food.export', ['month' => $currentMonth->format('Y-m')]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                <span>Export Excel</span>
            </a>
            <a href="{{ route('food.print', ['month' => $currentMonth->format('Y-m')]) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-kanivu-700 hover:bg-kanivu-900 text-white text-xs font-bold transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Export PDF</span>
            </a>
            <a href="{{ route('qr.food') }}" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">Mobile QR View</a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-8 space-y-6">
            <!-- Monthly Calendar Grid -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="grid grid-cols-7 bg-slate-100 border-b border-slate-200 text-center text-[11px] font-extrabold uppercase text-slate-600 py-2.5">
                    <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                </div>
                <div class="grid grid-cols-7 divide-x divide-y divide-slate-100">
                    @foreach ($calendarDays as $cell)
                        <div class="min-h-24 p-2 {{ $cell['inMonth'] ? 'bg-white' : 'bg-slate-50/70 text-slate-400' }} {{ $cell['isToday'] ? 'ring-2 ring-inset ring-amber-400 bg-amber-50/30' : '' }}">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-xs font-bold {{ $cell['isToday'] ? 'text-amber-700' : '' }}">{{ $cell['date']->day }}</span>
                                <a href="{{ route('qr.food', ['date' => $cell['date']->toDateString()]) }}" class="text-[10px] text-kanivu-600 hover:underline">+</a>
                            </div>
                            <div class="space-y-1">
                                @foreach ($cell['items'] as $entry)
                                    <div class="px-1.5 py-1 rounded bg-amber-100 text-amber-900 text-[10px] font-semibold truncate" title="{{ $entry->donor_name }} ({{ $entry->mealTypeLabel() }})">
                                        {{ strtoupper(substr($entry->meal_type, 0, 1)) }}: {{ $entry->donor_name }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Month Sponsorship List -->
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-900">Sponsorships in {{ $currentMonth->format('F Y') }}</h2>
                        <span class="text-xs font-semibold text-slate-500">{{ $sponsorships->count() }} record(s)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('food.export', ['month' => $currentMonth->format('Y-m')]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                            <span>Excel</span>
                        </a>
                        <a href="{{ route('food.print', ['month' => $currentMonth->format('Y-m')]) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-kanivu-50 hover:bg-kanivu-100 text-kanivu-800 border border-kanivu-200 text-xs font-bold transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>PDF</span>
                        </a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Date &amp; Meal</th>
                                <th class="px-4 py-3">Donor</th>
                                <th class="px-4 py-3">Occasion</th>
                                <th class="px-4 py-3">Amount</th>
                                <th class="px-4 py-3">Reminder</th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($sponsorships as $sp)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900">{{ $sp->sponsorship_date->format('d M Y') }}</div>
                                        <div class="text-xs text-amber-700 font-semibold">{{ $sp->mealTypeLabel() }}</div>
                                        @if (($sp->booking_type ?? 'single') !== 'single')
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded bg-kanivu-50 text-kanivu-700 text-[10px] font-bold">
                                                {{ $sp->booking_type === 'weekly_pattern' ? 'Weekly Series' : 'Range / Month' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900">{{ $sp->donor_name }}</div>
                                        <div class="text-xs text-slate-500">{{ $sp->donor_phone }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        <span class="font-semibold">{{ $sp->occasionLabel() }}</span>
                                        @if ($sp->occasion_person_name)
                                            <div class="text-slate-500">{{ $sp->occasion_person_name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-bold text-slate-900">{{ $sp->formatted_amount }}</td>
                                    <td class="px-4 py-3 text-xs">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 font-semibold">{{ $sp->reminderFrequencyLabel() }}</span>
                                        @if ($sp->next_reminder_date)
                                            <div class="text-slate-500 mt-0.5">Next: {{ $sp->next_reminder_date->format('d M Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right space-y-1">
                                        <form method="POST" action="{{ route('food.sponsorships.destroy', $sp) }}" onsubmit="return confirm('Remove this sponsorship?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Delete</button>
                                        </form>
                                        @if ($sp->batch_group_id)
                                            <form method="POST" action="{{ route('food.batches.destroy', $sp->batch_group_id) }}" onsubmit="return confirm('Remove ALL dates in this recurring/month booking?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-[10px] font-bold text-slate-500 hover:text-rose-700 hover:underline">Delete Series</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No sponsorships recorded for this month yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- On-Call / "Call Me Anytime" Standby Sponsors -->
            <div class="bg-white rounded-2xl border border-emerald-200 overflow-hidden" x-data="{ showAddStandby: false }">
                <div class="px-5 py-4 border-b border-emerald-100 bg-emerald-50/60 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-extrabold text-emerald-950">On-Call / Standby Sponsors ({{ $standbyDonors->where('is_active', true)->count() }} active)</h2>
                        <p class="text-xs text-emerald-800">Donors who said &ldquo;Call me anytime you have an open slot — I will sponsor.&rdquo;</p>
                    </div>
                    <button @click="showAddStandby = !showAddStandby" type="button"
                            class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition">
                        + Add Standby Sponsor
                    </button>
                </div>

                <!-- Add Standby Sponsor Form -->
                <div x-show="showAddStandby" x-transition style="display: none;" class="p-5 bg-slate-50 border-b border-slate-200">
                    <form method="POST" action="{{ route('food.standby.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Donor Name *</label>
                            <input type="text" name="donor_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Phone Number *</label>
                            <input type="text" name="donor_phone" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Preferred Meal</label>
                            <select name="preferred_meal" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach ($preferredMeals as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Email (Optional)</label>
                            <input type="email" name="donor_email" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <input type="text" name="notes" placeholder="Notes (e.g. Prefers Friday lunch, short notice OK)" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        </div>
                        <div>
                            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold">Save Standby Sponsor</button>
                        </div>
                    </form>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($standbyDonors as $donor)
                        <div class="p-4 space-y-3 {{ !$donor->is_active ? 'opacity-60' : '' }}" x-data="{ assignOpen: false }">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-sm text-slate-900">{{ $donor->donor_name }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">{{ $donor->preferredMealLabel() }}</span>
                                        @if (!$donor->is_active)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">Paused</span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-600 mt-0.5">
                                        <a href="tel:{{ $donor->donor_phone }}" class="font-semibold text-kanivu-700 hover:underline">{{ $donor->donor_phone }}</a>
                                        @if ($donor->last_called_date) &bull; Last called: {{ $donor->last_called_date->format('d M Y') }} @endif
                                        @if ($donor->last_sponsored_date) &bull; Last sponsored: {{ $donor->last_sponsored_date->format('d M Y') }} @endif
                                    </p>
                                    @if ($donor->notes)
                                        <p class="text-xs text-slate-500 mt-0.5 italic">{{ $donor->notes }}</p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    <button @click="assignOpen = !assignOpen" type="button"
                                            class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">
                                        Assign to Date
                                    </button>
                                    <form method="POST" action="{{ route('food.standby.called', $donor) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-bold text-slate-700">Called Today</button>
                                    </form>
                                    <form method="POST" action="{{ route('food.standby.toggle', $donor) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">{{ $donor->is_active ? 'Pause' : 'Resume' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('food.standby.destroy', $donor) }}" onsubmit="return confirm('Remove this standby sponsor?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-rose-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </div>

                            <form x-show="assignOpen" x-transition style="display: none;"
                                  method="POST" action="{{ route('food.standby.assign', $donor) }}"
                                  class="rounded-xl bg-amber-50/70 border border-amber-200 p-3 grid grid-cols-1 sm:grid-cols-4 gap-2 items-end">
                                @csrf
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-amber-900 mb-1">Open Date *</label>
                                    <input type="date" name="sponsorship_date" value="{{ today()->toDateString() }}" required class="w-full rounded-lg border border-amber-300 px-2.5 py-1.5 text-xs bg-white">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-amber-900 mb-1">Meal Slot *</label>
                                    <select name="meal_type" class="w-full rounded-lg border border-amber-300 px-2.5 py-1.5 text-xs bg-white">
                                        @foreach ($mealTypes as $k => $lbl)
                                            <option value="{{ $k }}" @selected($donor->preferred_meal === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-amber-900 mb-1">Amount (₹)</label>
                                    <input type="text" name="amount_rupees" value="3000.00" class="w-full rounded-lg border border-amber-300 px-2.5 py-1.5 text-xs bg-white">
                                </div>
                                <button type="submit" class="py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">Confirm Booking</button>
                            </form>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-500">No on-call standby sponsors added yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="xl:col-span-4 space-y-6">
            <!-- Due Donor Reminders Inbox -->
            <div class="bg-white rounded-2xl border border-kanivu-200 p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-extrabold text-kanivu-900">Due Donor Reminders</h2>
                        <p class="text-xs text-slate-500">Auto-checked daily + Artisan command</p>
                    </div>
                    <form method="POST" action="{{ route('food.reminders.generate') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-kanivu-700 text-white text-xs font-bold">Check Now</button>
                    </form>
                </div>

                <div class="space-y-2.5">
                    @forelse ($pendingReminders as $rem)
                        <div class="rounded-xl border border-kanivu-100 bg-kanivu-50/70 p-3 space-y-2">
                            <div class="flex justify-between items-start gap-2">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">{{ $rem->foodSponsorship?->donor_name }}</p>
                                    <p class="text-xs text-slate-600">{{ $rem->foodSponsorship?->donor_phone }} • {{ $rem->foodSponsorship?->mealTypeLabel() }}</p>
                                </div>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ $rem->frequency }}</span>
                            </div>
                            <p class="text-xs text-slate-500">Due Date: <span class="font-semibold text-slate-700">{{ $rem->due_date->format('d M Y') }}</span></p>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('food.reminders.update', $rem) }}" class="flex-1">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="sent">
                                    <button type="submit" class="w-full py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Mark Sent</button>
                                </form>
                                <form method="POST" action="{{ route('food.reminders.update', $rem) }}" class="flex-1">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="dismissed">
                                    <button type="submit" class="w-full py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold">Dismiss</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 bg-slate-50 rounded-xl p-4 text-center">No pending donor reminders due right now.</p>
                    @endforelse
                </div>
            </div>

            <!-- Add New Sponsorship Form (Single / Full Month Range / Every Weekday) -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5"
                 x-data="{
                     bookingType: '{{ old('booking_type', 'single') }}',
                     startDate: '{{ old('sponsorship_date', today()->toDateString()) }}',
                     endDate: '{{ old('end_date', today()->endOfMonth()->toDateString()) }}',
                     setFullMonth() {
                         const d = this.startDate ? new Date(this.startDate + 'T00:00:00') : new Date();
                         const y = d.getFullYear(), m = d.getMonth();
                         const pad = (n) => String(n).padStart(2, '0');
                         const first = `${y}-${pad(m + 1)}-01`;
                         const lastDay = new Date(y, m + 1, 0).getDate();
                         this.startDate = first;
                         this.endDate = `${y}-${pad(m + 1)}-${pad(lastDay)}`;
                     },
                     addDays(n) {
                         const d = this.startDate ? new Date(this.startDate + 'T00:00:00') : new Date();
                         d.setDate(d.getDate() + n);
                         const pad = (x) => String(x).padStart(2, '0');
                         this.endDate = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                     }
                 }">
                <h2 class="font-extrabold text-slate-900 mb-3">+ Book Meal Sponsorship</h2>
                <form method="POST" action="{{ route('food.sponsorships.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Booking Type *</label>
                        <select name="booking_type" x-model="bookingType" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white font-semibold">
                            @foreach ($bookingTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-2" :class="bookingType !== 'single' ? 'sm:grid-cols-2' : ''">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1" x-text="bookingType === 'single' ? 'Sponsorship Date *' : 'Start Date *'">Sponsorship Date *</label>
                            <input type="date" name="sponsorship_date" x-model="startDate" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div x-show="bookingType !== 'single'" x-transition>
                            <label class="block text-xs font-bold text-slate-600 mb-1">End Date *</label>
                            <input type="date" name="end_date" x-model="endDate" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div x-show="bookingType === 'range'" x-transition class="flex flex-wrap gap-1.5">
                        <button type="button" @click="addDays(6)" class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold hover:bg-amber-100">Full Week (7d)</button>
                        <button type="button" @click="setFullMonth()" class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold hover:bg-amber-100">Full Month</button>
                    </div>

                    <div x-show="bookingType === 'weekly_pattern'" x-transition class="bg-kanivu-50/70 border border-kanivu-100 rounded-xl p-3 space-y-2">
                        <label class="block text-xs font-bold text-kanivu-800">Repeat Every *</label>
                        <select name="repeat_weekday" class="w-full rounded-lg border border-kanivu-200 px-3 py-2 text-sm bg-white">
                            @foreach ($weekdays as $dayKey => $dayLabel)
                                <option value="{{ $dayKey }}" @selected(old('repeat_weekday', 'sun') === $dayKey)>Every {{ $dayLabel }}</option>
                            @endforeach
                        </select>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="setFullMonth()" class="px-2 py-0.5 rounded bg-white border border-kanivu-200 text-[10px] font-bold text-kanivu-700">This Month</button>
                            <button type="button" @click="addDays(90)" class="px-2 py-0.5 rounded bg-white border border-kanivu-200 text-[10px] font-bold text-kanivu-700">3 Months</button>
                            <button type="button" @click="addDays(175)" class="px-2 py-0.5 rounded bg-white border border-kanivu-200 text-[10px] font-bold text-kanivu-700">6 Months</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Meal Type *</label>
                        <select name="meal_type" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($mealTypes as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Donor Name *</label>
                        <input type="text" name="donor_name" value="{{ old('donor_name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Donor Phone *</label>
                        <input type="text" name="donor_phone" value="{{ old('donor_phone') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Occasion</label>
                            <select name="occasion" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach ($occasions as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1" x-text="bookingType === 'single' ? 'Amount (₹)' : 'Per-Day Amount (₹)'">Amount (₹)</label>
                            <input type="text" name="amount_rupees" value="{{ old('amount_rupees', '3000.00') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Honoree Name</label>
                        <input type="text" name="occasion_person_name" value="{{ old('occasion_person_name') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Reminder</label>
                            <select name="reminder_frequency" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach ($frequencies as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Next Reminder</label>
                            <input type="date" name="next_reminder_date" value="{{ old('next_reminder_date') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Remarks</label>
                        <textarea name="remarks" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('remarks') }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold"
                            x-text="bookingType === 'single' ? 'Save Sponsorship' : 'Book All Matching Dates'">
                        Save Sponsorship
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

