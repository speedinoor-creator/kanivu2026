@php
    $scheduleDefaults = $scheduleDefaults ?? [];
    $schedule = [
        'bookingType' => old('booking_type', $scheduleDefaults['bookingType'] ?? 'single'),
        'startDate' => old('sponsorship_date', $defaultDate->toDateString()),
        'repeatCount' => (int) old('repeat_count', $scheduleDefaults['repeatCount'] ?? (old('booking_type') === 'yearly' ? 5 : 1)),
        'repeatCountTouched' => old('repeat_count') !== null || ($scheduleDefaults['repeatCountTouched'] ?? false),
        'weekdays' => array_values((array) old('repeat_weekdays', $scheduleDefaults['weekdays'] ?? [])),
        'monthDays' => array_map('intval', (array) old('repeat_days', $scheduleDefaults['monthDays'] ?? [])),
        'amount' => old('amount_rupees', $scheduleDefaults['amount'] ?? '3000.00'),
        'limit' => \App\Models\FoodSponsorship::MAX_BOOKINGS,
    ];
@endphp
<div class="space-y-3" x-init="configure(@js($schedule))">
    <label class="block text-xs font-bold text-slate-600">Booking schedule *
        <select name="booking_type" x-model="bookingType" required
                @change="setBookingType($event.target.value)"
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
                    <input type="checkbox" class="sr-only" name="repeat_weekdays[]" value="{{ $key }}" x-model="weekdays"
                           @checked(in_array($key, $schedule['weekdays'], true)) aria-label="{{ $day }}">
                    {{ substr($day, 0, 3) }}
                </label>
            @endforeach
        </div>
    </fieldset>
    <fieldset x-show="bookingType === 'monthly'" :disabled="bookingType !== 'monthly'" style="display: none">
        <legend class="mb-2 text-xs font-bold text-slate-600">Calendar day(s) of the month *</legend>
        <div class="grid grid-cols-7 gap-1.5 sm:grid-cols-8">
            @for ($day = 1; $day <= 31; $day++)
                <label class="flex aspect-square cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-xs font-bold text-slate-700 hover:border-kanivu-400 has-checked:border-kanivu-700 has-checked:bg-kanivu-700 has-checked:text-white has-focus-visible:outline-2 has-focus-visible:outline-offset-2">
                    <input type="checkbox" class="sr-only" name="repeat_days[]" value="{{ $day }}" x-model.number="monthDays"
                           @checked(in_array($day, $schedule['monthDays'], true)) aria-label="Day {{ $day }}">
                    {{ $day }}
                </label>
            @endfor
        </div>
    </fieldset>
    <div class="grid gap-3" :class="bookingType !== 'single' ? 'sm:grid-cols-2' : 'grid-cols-1'">
        <label class="min-w-0 text-xs font-bold text-slate-600">
            <span>Start date *</span>
            <input type="date" name="sponsorship_date" x-model="startDate" required class="mt-1 block w-full min-w-0 rounded-xl border border-slate-300 px-2 py-2 text-sm font-medium text-slate-900">
        </label>
        <label x-show="bookingType !== 'single'" style="display: none" class="min-w-0 text-xs font-bold text-slate-600">
            <span x-text="repeatCountLabel">Number of Weeks *</span>
            <input type="number" name="repeat_count" min="1" max="{{ \App\Models\FoodSponsorship::MAX_BOOKINGS }}" step="1"
                   value="{{ $schedule['repeatCount'] }}" x-model.number="repeatCount" @input="repeatCountTouched = true"
                   :disabled="bookingType === 'single'" required
                   class="mt-1 block w-full min-w-0 rounded-xl border border-slate-300 px-2 py-2 text-sm font-medium text-slate-900">
        </label>
    </div>
    <div x-show="bookingType !== 'single'" style="display: none" class="space-y-3">
        <div class="rounded-xl bg-kanivu-50 p-3 text-kanivu-900">
            <p role="status" class="text-sm font-extrabold" x-text="preview"></p>
            <p class="mt-1 text-xs leading-relaxed">Each generated date creates a separate booking row. The amount applies to each date; reminders, if selected, start from the first booking.</p>
        </div>
    </div>
</div>
