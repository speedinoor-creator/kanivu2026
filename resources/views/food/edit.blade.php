@extends('layouts.portal')

@section('title', 'Edit donor • KANIVU Trust')

@section('content')
@php
    $backUrl = route('food.index', ['month' => $month]).($standby ? '#standby-donors' : '');
    $action = $standby
        ? route('food.standby.update', ['standbyDonor' => $donor, 'month' => $month])
        : route('food.sponsorships.update', $donor);
    $mealField = $standby ? 'preferred_meal' : 'meal_type';
    $inputClass = 'mt-1.5 block w-full min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-900 focus:outline-kanivu-700';
@endphp
<div class="mx-auto max-w-3xl">
    <a href="{{ $backUrl }}" class="text-sm font-bold text-kanivu-700 hover:underline">&larr; Food &amp; Reminders</a>
    <form method="POST" action="{{ $action }}" class="mt-4 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white text-xs font-bold text-slate-700">
        @csrf
        @method('PATCH')
        <header class="p-5 sm:p-6">
            <h1 class="text-xl font-extrabold text-slate-900">{{ $standby ? 'Edit standby donor' : 'Edit sponsorship' }}</h1>
            <p class="mt-1 text-sm font-medium wrap-anywhere text-slate-600">
                {{ $donor->donor_name }}
                @unless ($standby)
                    &middot; {{ $donor->sponsorship_date->format('j F Y') }} &middot; {{ $donor->mealTypeLabel() }}
                @endunless
            </p>
            @if ($standby || $donor->batch_group_id)
                <p class="mt-3 rounded-xl bg-amber-50 p-3 font-medium text-amber-900">
                    {{ $standby ? 'These changes apply to future assignments. Existing bookings keep their saved details.' : 'You are editing one booking. Other dates in this series will stay the same.' }}
                </p>
            @endif
        </header>

        <section class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <h2 class="text-sm font-extrabold text-slate-900 sm:col-span-2">Donor details</h2>
            <label class="sm:col-span-2">Donor name *
                <input name="donor_name" type="text" required maxlength="150" value="{{ old('donor_name', $donor->donor_name) }}" class="{{ $inputClass }}">
            </label>
            <label>Phone number *
                <input name="donor_phone" type="tel" required maxlength="25" value="{{ old('donor_phone', $donor->donor_phone) }}" class="{{ $inputClass }}">
            </label>
            <label>Email
                <input name="donor_email" type="email" maxlength="160" value="{{ old('donor_email', $donor->donor_email) }}" class="{{ $inputClass }}">
            </label>
        </section>

        <section class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <h2 class="text-sm font-extrabold text-slate-900 sm:col-span-2">{{ $standby ? 'Preferences' : 'Meal booking' }}</h2>
            @unless ($standby)
                <label>Sponsorship date *
                    <input type="date" name="sponsorship_date" required value="{{ old('sponsorship_date', $donor->sponsorship_date->toDateString()) }}" class="{{ $inputClass }}">
                </label>
            @endunless
            <label class="min-w-0 {{ $standby ? 'sm:col-span-2' : '' }}">{{ $standby ? 'Preferred meal' : 'Meal type' }} *
                <select name="{{ $mealField }}" required class="{{ $inputClass }}">
                    @foreach ($mealTypes as $key => $label)
                        <option value="{{ $key }}" @selected(old($mealField, $donor->{$mealField}) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            @if ($standby)
                <label class="sm:col-span-2">Notes
                    <textarea name="notes" rows="3" maxlength="1000" class="{{ $inputClass }}">{{ old('notes', $donor->notes) }}</textarea>
                </label>
            @else
                <label class="min-w-0">Occasion *
                    <select name="occasion" required class="{{ $inputClass }}">
                        @foreach ($occasions as $key => $label)
                            <option value="{{ $key }}" @selected(old('occasion', $donor->occasion) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Amount (₹)
                    <input name="amount_rupees" type="number" inputmode="decimal" min="0" step="0.01" value="{{ old('amount_rupees', $donor->amount_decimal) }}" class="{{ $inputClass }}">
                </label>
                <label class="sm:col-span-2">Honoree name
                    <input name="occasion_person_name" type="text" maxlength="150" value="{{ old('occasion_person_name', $donor->occasion_person_name) }}" class="{{ $inputClass }}">
                </label>
                <label class="sm:col-span-2">Remarks
                    <textarea name="remarks" rows="3" maxlength="1000" class="{{ $inputClass }}">{{ old('remarks', $donor->remarks) }}</textarea>
                </label>
            @endif
        </section>

        @unless ($standby)
            <section class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6" x-data="{ frequency: @js(old('reminder_frequency', $donor->reminder_frequency)) }">
                <h2 class="text-sm font-extrabold text-slate-900 sm:col-span-2">Donor reminders</h2>
                <label>Frequency *
                    <select name="reminder_frequency" required x-model="frequency" @change="$refs.nextDate.value = ''" class="{{ $inputClass }}">
                        @foreach ($frequencies as $key => $label)
                            <option value="{{ $key }}" @selected(old('reminder_frequency', $donor->reminder_frequency) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label x-show="frequency !== 'none'">Next reminder
                    <input type="date" x-ref="nextDate" name="next_reminder_date" value="{{ old('next_reminder_date', $donor->next_reminder_date?->toDateString()) }}" class="{{ $inputClass }}">
                </label>
                <p class="font-medium leading-relaxed text-slate-500 sm:col-span-2">
                    <span x-show="frequency !== 'none'">Leave the next date blank to calculate it from the sponsorship date.</span>
                    Changes apply to future reminders. Existing reminders stay in the inbox or history.
                </p>
            </section>
        @endunless

        <footer class="flex items-center justify-end gap-4 p-5 sm:p-6">
            <a href="{{ $backUrl }}" class="text-sm font-bold text-slate-600 hover:underline">Cancel</a>
            <button type="submit" class="cursor-pointer rounded-xl bg-kanivu-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-kanivu-900">Save Changes</button>
        </footer>
    </form>
</div>
@endsection
