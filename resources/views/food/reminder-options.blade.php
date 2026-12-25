@php
    $selectedFrequency = old('reminder_frequency', $frequencyDefault);
    $selectedWeekdays = array_map('strval', (array) old('recurrence_weekdays', $recurrenceWeekdaysDefault));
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

    <label x-show="frequency !== 'none'" style="display: none">Start Date *
        <input type="date" name="reminder_start_date" value="{{ old('reminder_start_date', $reminderStartDateDefault) }}"
            @disabled($selectedFrequency === 'none') :disabled="frequency === 'none'"
            :required="frequency !== 'none'" class="{{ $inputClass }}">
    </label>
    <label x-show="frequency !== 'none'" style="display: none">End Date *
        <input type="date" name="reminder_end_date" value="{{ old('reminder_end_date', $reminderEndDateDefault) }}"
            @disabled($selectedFrequency === 'none') :disabled="frequency === 'none'"
            :required="frequency !== 'none'" class="{{ $inputClass }}">
    </label>

    <fieldset x-show="frequency === 'weekly'" style="display: none" class="sm:col-span-2">
        <legend class="mb-2">Weekdays *</legend>
        <div class="flex flex-wrap gap-x-4 gap-y-2">
            @foreach ($reminderWeekdays as $key => $label)
                <label class="inline-flex items-center gap-1.5 font-medium">
                    <input type="checkbox" name="recurrence_weekdays[]" value="{{ $key }}"
                        @checked(in_array((string) $key, $selectedWeekdays, true))
                        @disabled($selectedFrequency !== 'weekly') :disabled="frequency !== 'weekly'"
                        class="rounded border-slate-300 text-kanivu-700 focus:ring-kanivu-700">
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </fieldset>

    <label x-show="frequency === 'monthly'" style="display: none">Day of month *
        <select name="recurrence_day" @disabled($selectedFrequency !== 'monthly') :disabled="frequency !== 'monthly'" :required="frequency === 'monthly'" class="{{ $inputClass }}">
            <option value="">Select a day</option>
            @for ($day = 1; $day <= 31; $day++)
                <option value="{{ $day }}" @selected((string) $selectedDay === (string) $day)>{{ $day }}</option>
            @endfor
        </select>
    </label>
    <label x-show="frequency === 'yearly'" style="display: none">Month *
        <select name="recurrence_month" @disabled($selectedFrequency !== 'yearly') :disabled="frequency !== 'yearly'" :required="frequency === 'yearly'" class="{{ $inputClass }}">
            <option value="">Select a month</option>
            @foreach ($reminderMonths as $key => $label)
                <option value="{{ $key }}" @selected((string) $selectedMonth === (string) $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label x-show="frequency === 'yearly'" style="display: none">Day of month *
        <select name="recurrence_day" @disabled($selectedFrequency !== 'yearly') :disabled="frequency !== 'yearly'" :required="frequency === 'yearly'" class="{{ $inputClass }}">
            <option value="">Select a day</option>
            @for ($day = 1; $day <= 31; $day++)
                <option value="{{ $day }}" @selected((string) $selectedDay === (string) $day)>{{ $day }}</option>
            @endfor
        </select>
    </label>

    <p class="font-medium leading-relaxed text-slate-500 sm:col-span-2">
        Weekly reminders can use multiple weekdays. Monthly and yearly rules generate one reminder per matching period inside the selected date range; shorter months use their last day.
    </p>
</div>
