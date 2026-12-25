@php
    $bookingFailed = $errors->any() && session()->hasOldInput('booking_type');
@endphp
<dialog id="book-meal" aria-labelledby="booking-title" x-data="bookingSchedule"
        @book-meal.window="if ($event.detail.date) selectDate($event.detail.date); $el.showModal()"
        x-init="if (location.hash === '#book-meal' || @js($bookingFailed)) {
            if (location.hash === '#book-meal') history.replaceState(history.state, '', location.pathname + location.search);
            $nextTick(() => $el.showModal())
        }"
        class="m-auto max-h-[92dvh] w-[min(40rem,94vw)] overflow-y-auto overscroll-contain rounded-2xl bg-white text-slate-900 shadow-xl backdrop:bg-slate-950/50">
    <form method="POST" action="{{ route('food.sponsorships.store') }}">
        @csrf
        <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4">
            <h2 id="booking-title" class="text-lg font-extrabold">Book Meal Sponsorship</h2>
            <button type="button" aria-label="Close booking" @click="$el.closest('dialog').close()"
                    class="size-9 shrink-0 cursor-pointer rounded-full bg-slate-100 text-xl hover:bg-slate-200">&times;</button>
        </header>
        <div class="space-y-4 p-5">
            @if ($bookingFailed)
                <ul role="alert" class="list-inside list-disc rounded-xl bg-rose-50 p-3 text-sm text-rose-800">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            @include('food.booking-schedule', ['defaultDate' => $currentMonth->isCurrentMonth() ? today() : $currentMonth])
            <div>
                <label for="booking-meal_type" class="block text-xs font-bold text-slate-600 mb-1">Meal Type *</label>
                <select id="booking-meal_type" name="meal_type" class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach ($mealTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old('meal_type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="booking-donor_name" class="block text-xs font-bold text-slate-600 mb-1">Donor Name *</label>
                    <input type="text" id="booking-donor_name" name="donor_name" value="{{ old('donor_name') }}" required class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="booking-donor_phone" class="block text-xs font-bold text-slate-600 mb-1">Donor Phone *</label>
                    <input type="tel" id="booking-donor_phone" name="donor_phone" value="{{ old('donor_phone') }}" required class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="booking-occasion" class="block text-xs font-bold text-slate-600 mb-1">Occasion</label>
                    <select id="booking-occasion" name="occasion" class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach ($occasions as $key => $label)
                            <option value="{{ $key }}" @selected(old('occasion') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="booking-amount_rupees" class="block text-xs font-bold text-slate-600 mb-1" x-text="bookingType === 'single' ? 'Amount (₹)' : 'Per-Day Amount (₹)'">Amount (₹)</label>
                    <input type="text" id="booking-amount_rupees" name="amount_rupees" x-model="amount" inputmode="decimal" value="{{ old('amount_rupees', '3000.00') }}" class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="booking-occasion_person_name" class="block text-xs font-bold text-slate-600 mb-1">Honoree Name</label>
                <input type="text" id="booking-occasion_person_name" name="occasion_person_name" value="{{ old('occasion_person_name') }}" class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="booking-reminder_frequency" class="block text-xs font-bold text-slate-600 mb-1">Reminder</label>
                    <select id="booking-reminder_frequency" name="reminder_frequency" class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach ($frequencies as $key => $label)
                            <option value="{{ $key }}" @selected(old('reminder_frequency') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="booking-next_reminder_date" class="block text-xs font-bold text-slate-600 mb-1">Next Reminder</label>
                    <input type="date" id="booking-next_reminder_date" name="next_reminder_date" value="{{ old('next_reminder_date') }}" class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label for="booking-remarks" class="block text-xs font-bold text-slate-600 mb-1">Remarks</label>
                <textarea id="booking-remarks" name="remarks" rows="2" class="w-full min-w-0 rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('remarks') }}</textarea>
            </div>
        </div>
        <footer class="sticky bottom-0 flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-white px-5 py-4 text-sm font-bold">
            <button type="button" @click="$el.closest('dialog').close()" class="cursor-pointer rounded-xl px-4 py-2.5 text-slate-700 hover:bg-slate-100">Cancel</button>
            <button type="submit" class="cursor-pointer rounded-xl bg-kanivu-700 px-5 py-2.5 text-white hover:bg-kanivu-900 disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="dateCount === 0 || dateCount > limit" x-text="bookingType === 'single' ? 'Save Sponsorship' : 'Book All Matching Dates'">
                Save Sponsorship
            </button>
        </footer>
    </form>
</dialog>
