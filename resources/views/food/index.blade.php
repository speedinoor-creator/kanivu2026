@extends('layouts.portal', ['portalPage' => 'food'])

@section('title', 'Food Sponsorship Calendar & Reminders • KANIVU Trust')

@section('content')
<div class="space-y-6">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">Food Sponsorship Calendar</h1>
            <p class="mt-1 text-sm text-slate-600">Select a date or donor to see the full booking details.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-sm font-bold">
            <a href="#donor-reminders" class="inline-flex items-center gap-2 rounded-xl border border-kanivu-200 bg-white px-3 py-2 text-kanivu-700 hover:bg-kanivu-50">
                Reminders <span class="rounded-full bg-kanivu-100 px-2 py-0.5 text-xs">{{ $pendingReminders->count() }}</span>
            </a>
            @can('view-qr-food')
                <a href="{{ route('qr.food') }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-slate-700 hover:bg-slate-100">Mobile QR View</a>
            @endcan
            @can('manage-food')
                <button type="button" x-data @click="$dispatch('book-meal')" aria-haspopup="dialog" aria-controls="book-meal"
                        class="cursor-pointer rounded-xl bg-kanivu-700 px-4 py-2.5 text-white hover:bg-kanivu-900">+ Book Meal Sponsorship</button>
            @endcan
        </div>
    </header>

    @include('food.calendar')

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="min-w-0 xl:col-span-8 space-y-6">
            <!-- Month Sponsorship List -->
            <div id="sponsorships" class="scroll-mt-20 bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-slate-900">{{ request('scope') === 'all' ? 'Sponsorships across all months' : 'Sponsorships in '.$currentMonth->format('F Y') }}</h2>
                        <span class="text-xs font-semibold text-slate-500">{{ $sponsorships->total() }} record(s) &middot; Exports cover all of {{ $currentMonth->format('F Y') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <a data-csv href="{{ route('food.export', ['month' => $currentMonth->format('Y-m')]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 text-xs font-bold transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                            <span>Excel</span>
                        </a>
                        <a href="{{ route('food.print', ['month' => $currentMonth->format('Y-m')]) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-kanivu-50 hover:bg-kanivu-100 text-kanivu-800 border border-kanivu-200 text-xs font-bold transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>PDF</span>
                        </a>
                    </div>
                </div>
                <form method="GET" action="{{ route('food.index') }}#sponsorships" class="flex flex-wrap items-end gap-2 border-b border-slate-100 p-4 text-xs font-bold text-slate-600">
                    <input type="hidden" name="month" value="{{ $currentMonth->format('Y-m') }}">
                    <label class="min-w-0 grow basis-44">Find donor
                        <input type="search" name="search" maxlength="150" value="{{ request()->string('search') }}" placeholder="Name, phone, email or honoree"
                               class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-medium text-slate-900">
                    </label>
                    <label>Dates
                        <select name="scope" class="mt-1 block rounded-xl border border-slate-300 bg-white px-2 py-2 text-sm font-medium text-slate-900">
                            <option value="month">{{ $currentMonth->format('M Y') }}</option>
                            <option value="all" @selected(request('scope') === 'all')>All months</option>
                        </select>
                    </label>
                    <label>Sort by
                        <select name="sort" class="mt-1 block rounded-xl border border-slate-300 bg-white px-2 py-2 text-sm font-medium text-slate-900">
                            @foreach (['date_asc' => 'Date ↑', 'date_desc' => 'Date ↓', 'donor_asc' => 'Donor A–Z', 'donor_desc' => 'Donor Z–A', 'amount_desc' => 'Amount ↓', 'amount_asc' => 'Amount ↑'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('sort') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="cursor-pointer rounded-xl bg-kanivu-700 px-4 py-2.5 text-sm text-white hover:bg-kanivu-900">Search</button>
                    <a href="{{ route('food.index', ['month' => $currentMonth->format('Y-m')]) }}#sponsorships" class="px-2 py-3 text-kanivu-700 hover:underline">Reset</a>
                </form>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Date &amp; Meal</th>
                                <th class="px-4 py-3">Donor</th>
                                <th class="px-4 py-3">Occasion</th>
                                <th class="px-4 py-3">Amount</th>
                                <th class="px-4 py-3">Reminder</th>
                                @can('manage-food')
                                    <th class="px-4 py-3 text-right">Actions</th>
                                @endcan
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
                                                {{ $sp->bookingTypeLabel() }}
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
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 font-semibold">{{ $sp->reminderScheduleLabel() }}</span>
                                        @if ($sp->nextReminder)
                                            <div class="text-slate-500 mt-0.5">Next: {{ $sp->nextReminder->due_date->format('d M Y') }}</div>
                                        @endif
                                    </td>
                                    @can('manage-food')
                                        <td class="px-4 py-3 text-right">
                                            <div class="flex flex-wrap items-center justify-end gap-2">
                                                <a href="{{ route('food.sponsorships.edit', $sp) }}" aria-label="Edit {{ $sp->donor_name }} on {{ $sp->sponsorship_date->format('d M Y') }}"
                                                   class="inline-block rounded-lg border border-kanivu-200 px-3 py-1.5 text-xs font-bold text-kanivu-700 hover:bg-kanivu-50">Edit</a>
                                                <form method="POST" action="{{ route('food.sponsorships.destroy', $sp) }}" onsubmit="return confirm('Are you sure you want to delete this food sponsorship?');">
                                                    @csrf @method('DELETE')
                                                    <input type="hidden" name="month" value="{{ $currentMonth->format('Y-m') }}">
                                                    <input type="hidden" name="search" value="{{ request()->query('search') }}">
                                                    <input type="hidden" name="scope" value="{{ request()->query('scope') }}">
                                                    <input type="hidden" name="sort" value="{{ request()->query('sort') }}">
                                                    <input type="hidden" name="page" value="{{ request()->query('page') }}">
                                                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50">Delete</button>
                                                </form>
                                            </div>
                                            @if ($sp->batch_group_id)
                                                <form method="POST" action="{{ route('food.batches.destroy', $sp->batch_group_id) }}" class="mt-1" onsubmit="return confirm('Remove ALL dates in this recurring/month booking?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="text-[10px] font-bold text-slate-500 hover:text-rose-700 hover:underline">Delete Series</button>
                                                </form>
                                            @endif
                                        </td>
                                    @endcan
                                </tr>
                            @empty
                                <tr><td colspan="{{ auth()->user()->can('manage-food') ? 6 : 5 }}" class="px-4 py-8 text-center text-slate-500">No matching sponsorships. Try another name or date range.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($sponsorships->hasPages())
                    <div class="border-t border-slate-100 p-4">{{ $sponsorships->onEachSide(1)->links() }}</div>
                @endif
            </div>
            <!-- On-Call / "Call Me Anytime" Standby Sponsors -->
            <div id="standby-donors" class="scroll-mt-20 bg-white rounded-2xl border border-emerald-200 overflow-hidden" x-data="{ showAddStandby: false }">
                <div class="px-5 py-4 border-b border-emerald-100 bg-emerald-50/60 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-extrabold text-emerald-950">On-Call / Standby Sponsors ({{ $standbyActiveCount }} active)</h2>
                        <p class="text-xs text-emerald-800">Donors who said &ldquo;Call me anytime you have an open slot — I will sponsor.&rdquo;</p>
                    </div>
                    @can('manage-food')
                        <button @click="showAddStandby = !showAddStandby" type="button"
                                class="px-3.5 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition">
                            + Add Standby Sponsor
                        </button>
                    @endcan
                </div>

            @can('manage-food')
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
            @endcan

                <form method="GET" action="{{ route('food.index') }}#standby-donors" class="flex flex-wrap items-center gap-2 border-b border-slate-100 p-4 text-sm">
                    <input type="hidden" name="month" value="{{ $currentMonth->format('Y-m') }}">
                    <input type="search" name="standby_search" value="{{ request()->string('standby_search') }}" maxlength="150" aria-label="Search standby donors"
                           placeholder="Standby name, phone or email" class="min-w-0 grow basis-52 rounded-xl border border-slate-300 px-3 py-2">
                    <select name="standby_sort" aria-label="Sort standby donors" class="rounded-xl border border-slate-300 bg-white px-3 py-2">
                        <option value="asc">Name A–Z</option>
                        <option value="desc" @selected(request('standby_sort') === 'desc')>Name Z–A</option>
                        <option value="recent" @selected(request('standby_sort') === 'recent')>Newest first</option>
                    </select>
                    <button type="submit" class="cursor-pointer rounded-xl bg-kanivu-700 px-4 py-2.5 font-bold text-white hover:bg-kanivu-900">Search</button>
                    <a href="{{ route('food.index', ['month' => $currentMonth->format('Y-m')]) }}#standby-donors" class="px-2 text-xs font-bold text-kanivu-700 hover:underline">Reset</a>
                </form>
                <div class="divide-y divide-slate-100">
                    @forelse ($standbyDonors as $donor)
                        <div class="p-4 space-y-3 {{ !$donor->is_active ? 'opacity-60' : '' }}" x-data="{ assignOpen: false }">
                            <div class="flex flex-wrap items-center justify-between gap-3">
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
                                @can('manage-food')
                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <a href="{{ route('food.standby.edit', ['standbyDonor' => $donor, 'month' => $currentMonth->format('Y-m')]) }}"
                                           aria-label="Edit standby donor {{ $donor->donor_name }}" class="rounded-lg border border-kanivu-200 px-3 py-1.5 text-xs font-bold text-kanivu-700 hover:bg-kanivu-50">Edit</a>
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
                                @endcan
                            </div>

                            @can('manage-food')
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
                            @endcan
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-500">No matching standby donors.</div>
                    @endforelse
                </div>
                @if ($standbyDonors->hasPages())
                    <div class="border-t border-slate-100 p-4">{{ $standbyDonors->onEachSide(1)->links() }}</div>
                @endif
            </div>
        </div>

        <div class="xl:col-span-4 space-y-6">
            <!-- Donor Reminder Schedule -->
            <div id="donor-reminders" class="scroll-mt-20 bg-white rounded-2xl border border-kanivu-200 p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-extrabold text-kanivu-900">Pending Donor Reminders</h2>
                        <p class="text-xs text-slate-500">Generated follow-ups for scheduled donations</p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @forelse ($pendingReminders as $rem)
                        <div class="rounded-xl border border-kanivu-100 bg-kanivu-50/70 p-3 space-y-2">
                            <div class="flex justify-between items-start gap-2">
                                <div>
                                    <p class="text-sm font-bold text-slate-900">{{ $rem->foodSponsorship?->donor_name }}</p>
                                    <p class="text-xs text-slate-600">{{ $rem->foodSponsorship?->donor_phone }} • {{ $rem->mealSlotLabel() }}</p>
                                </div>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ $rem->scheduleLabel() }}</span>
                            </div>
                            <p class="text-xs text-slate-500">Due Date: <span class="font-semibold text-slate-700">{{ $rem->due_date->format('d M Y') }}</span></p>
                            @can('manage-food')
                                <div class="flex flex-wrap gap-2">
                                    @if ($rem->foodSponsorship)
                                        <a href="{{ route('food.sponsorships.edit', $rem->foodSponsorship) }}" aria-label="Edit booking for {{ $rem->foodSponsorship->donor_name }}"
                                           class="rounded-lg border border-kanivu-200 bg-white px-3 py-1.5 text-xs font-bold text-kanivu-700 hover:bg-kanivu-100">Edit</a>
                                    @endif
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
                            @endcan
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 bg-slate-50 rounded-xl p-4 text-center">No pending donor reminders due right now.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @can('manage-food')
        @include('food.booking-dialog')
    @endcan
</div>
@endsection

