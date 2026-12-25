@php
    $schedule = [
        'bookingType' => old('booking_type', 'single'),
        'startDate' => old('sponsorship_date', $defaultDate->toDateString()),
        'endDate' => old('end_date', $defaultDate->copy()->endOfMonth()->toDateString()),
        'weekdays' => array_values((array) old('repeat_weekdays', [])),
        'amount' => old('amount_rupees', '3000.00'),
        'limit' => \App\Models\FoodSponsorship::MAX_BOOKINGS,
    ];
@endphp
<div class="space-y-3" x-init="configure(@js($schedule))">
    <label class="block text-xs font-bold text-slate-600">Booking schedule *
        <select name="booking_type" x-model="bookingType" required
                class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900">
            @foreach ($bookingTypes as $key => $label)
                <option value="{{ $key }}" @selected($schedule['bookingType'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <fieldset x-show="bookingType === 'weekly_pattern'" :disabled="bookingType !== 'weekly_pattern'" style="display: none">
        <legend class="mb-2 text-xs font-bold text-slate-600">Repeat every week on *</legend>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($weekdays as $key => $day)
                <label class="cursor-pointer rounded-lg border border-slate-200 px-2.5 py-2 text-xs font-bold text-slate-700 hover:border-kanivu-400 has-checked:border-kanivu-700 has-checked:bg-kanivu-700 has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-offset-2">
                    <input type="checkbox" class="sr-only" name="repeat_weekdays[]" value="{{ $key }}" x-model="weekdays" aria-label="{{ $day }}">
                    {{ substr($day, 0, 3) }}
                </label>
            @endforeach
        </div>
    </fieldset>
    <div class="grid gap-3" :class="bookingType !== 'single' && 'sm:grid-cols-2'">
        <label class="min-w-0 text-xs font-bold text-slate-600">
            <span x-text="bookingType === 'single' ? 'Sponsorship date *' : 'Start date *'">Sponsorship date *</span>
            <input type="date" name="sponsorship_date" x-model="startDate" required class="mt-1 block w-full min-w-0 rounded-xl border border-slate-300 px-2 py-2 text-sm font-medium text-slate-900">
        </label>
        <label x-show="bookingType !== 'single'" style="display: none" class="min-w-0 text-xs font-bold text-slate-600">End date *
            <input type="date" name="end_date" x-model="endDate" :min="startDate" :disabled="bookingType === 'single'" required
                   class="mt-1 block w-full min-w-0 rounded-xl border border-slate-300 px-2 py-2 text-sm font-medium text-slate-900">
        </label>
    </div>
    <div x-show="bookingType !== 'single'" style="display: none" class="space-y-3">
        <div class="flex flex-wrap gap-1.5">
            @foreach (['week' => '7 days', 'month' => 'Full month', '3' => '3 months', '6' => '6 months', '12' => '12 months', 'year' => 'Full year'] as $period => $label)
                <button type="button" @click="setPeriod('{{ $period }}')" :disabled="!startDate"
                        class="cursor-pointer rounded-lg border border-kanivu-200 px-2.5 py-2 text-xs font-bold text-kanivu-700 hover:bg-kanivu-50 disabled:opacity-50">{{ $label }}</button>
            @endforeach
        </div>
        <div class="rounded-xl bg-kanivu-50 p-3 text-kanivu-900">
            <p role="status" class="text-sm font-extrabold" x-text="preview"></p>
            <p class="mt-1 text-xs leading-relaxed">The amount applies to each date. A reminder schedule, if selected, starts from the first booking.</p>
        </div>
    </div>
</div>
