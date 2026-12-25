@php
    $selectedFrequency = old('reminder_frequency', $frequencyDefault);
    $selectedWeekday = old('recurrence_weekday', $recurrenceWeekdayDefault);
    $selectedDay = old('recurrence_day', $recurrenceDayDefault);
    $selectedMonth = old('recurrence_month', $recurrenceMonthDefault);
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
    <label x-show="frequency === 'weekly'" style="display: none">Weekday *
        <select name="recurrence_weekday" required @disabled($selectedFrequency !== 'weekly') :disabled="frequency !== 'weekly'" class="{{ $inputClass }}">
            <option value="">Select a weekday</option>
            @foreach ($reminderWeekdays as $key => $label)
                <option value="{{ $key }}" @selected((string) $selectedWeekday === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label x-show="frequency === 'monthly'" style="display: none">Day of month *
        <select name="recurrence_day" required @disabled($selectedFrequency !== 'monthly') :disabled="frequency !== 'monthly'" class="{{ $inputClass }}">
            <option value="">Select a day</option>
            @for ($day = 1; $day <= 31; $day++)
                <option value="{{ $day }}" @selected((string) $selectedDay === (string) $day)>{{ $day }}</option>
            @endfor
        </select>
    </label>
    <label x-show="frequency === 'yearly'" style="display: none">Month *
        <select name="recurrence_month" required @disabled($selectedFrequency !== 'yearly') :disabled="frequency !== 'yearly'" class="{{ $inputClass }}">
            <option value="">Select a month</option>
            @foreach ($reminderMonths as $key => $label)
                <option value="{{ $key }}" @selected((string) $selectedMonth === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label x-show="frequency === 'yearly'" style="display: none">Day of month *
        <select name="recurrence_day" required @disabled($selectedFrequency !== 'yearly') :disabled="frequency !== 'yearly'" class="{{ $inputClass }}">
            <option value="">Select a day</option>
            @for ($day = 1; $day <= 31; $day++)
                <option value="{{ $day }}" @selected((string) $selectedDay === (string) $day)>{{ $day }}</option>
            @endfor
        </select>
    </label>
    <p class="font-medium leading-relaxed text-slate-500 sm:col-span-2">
        <span x-show="frequency === 'weekly'">Repeats every week on the selected weekday.</span>
        <span x-show="frequency === 'monthly'">Repeats every month; shorter months use their last day.</span>
        <span x-show="frequency === 'yearly'">Repeats every year on the selected month and day.</span>
        Existing reminders stay in the inbox or history.
    </p>
</div>
