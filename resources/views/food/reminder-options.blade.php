@php
    $selectedFrequency = old('reminder_frequency', $frequencyDefault);
    $selectedNextDate = old('next_reminder_date', $nextReminderDateDefault);
    $selectedDayOfMonth = old('reminder_day_of_month', $reminderDayOfMonthDefault);
    $selectedWeekday = old('reminder_weekday', $reminderWeekdayDefault);
@endphp
<div class="{{ $wrapperClass }}" x-data="{ frequency: @js($selectedFrequency) }">
    @if ($heading)
        <h2 class="text-sm font-extrabold text-slate-900 sm:col-span-2">Donor reminders</h2>
    @endif
    <label>Frequency *
        <select name="reminder_frequency" required x-model="frequency" class="{{ $inputClass }}">
            @foreach ($frequencies as $key => $label)
                <option value="{{ $key }}" @selected($selectedFrequency === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label x-show="frequency === 'yearly'" style="display: none">Next reminder date
        <input type="date" name="next_reminder_date" value="{{ $selectedNextDate }}"
               :disabled="frequency !== 'yearly'" class="{{ $inputClass }}">
    </label>
    <label x-show="frequency === 'monthly'" style="display: none">Day of month *
        <select name="reminder_day_of_month" required :disabled="frequency !== 'monthly'" class="{{ $inputClass }}">
            <option value="">Select a day</option>
            @for ($day = 1; $day <= 31; $day++)
                <option value="{{ $day }}" @selected((string) $selectedDayOfMonth === (string) $day)>{{ $day }}</option>
            @endfor
        </select>
    </label>
    <label x-show="frequency === 'weekly'" style="display: none">Weekday *
        <select name="reminder_weekday" required :disabled="frequency !== 'weekly'" class="{{ $inputClass }}">
            <option value="">Select a weekday</option>
            @foreach ($weekdays as $key => $label)
                <option value="{{ $key }}" @selected($selectedWeekday === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <p class="font-medium leading-relaxed text-slate-500 sm:col-span-2">
        <span x-show="frequency === 'yearly'">Leave the date blank to calculate it from the sponsorship date.</span>
        Existing reminders stay in the inbox or history.
    </p>
</div>
