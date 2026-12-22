@extends('layouts.portal')

@section('title', 'Medicine Management & Residents • KANIVU Trust')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Resident Directory &amp; Medicine Schedules</h1>
            <p class="text-sm text-slate-500">Manage residents, allergies, medicine timings, and daily administration records.</p>
        </div>
        <a href="{{ route('qr.meds') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
            Open Live QR Medicine View &rarr;
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Add Resident + Add Medicine Schedule -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5"
                 x-data="{
                     frequency: '{{ old('frequency', 'daily') }}',
                     times: {{ json_encode(old('administration_times', ['08:00'])) }},
                     setPreset(preset) {
                         if (preset === 1) this.times = ['08:00'];
                         if (preset === 2) this.times = ['08:00', '20:00'];
                         if (preset === 3) this.times = ['08:00', '13:30', '20:30'];
                         if (preset === 4) this.times = ['07:00', '12:00', '17:00', '21:30'];
                     },
                     addTime() {
                         if (this.times.length < 8) this.times.push('12:00');
                     },
                     removeTime(idx) {
                         if (this.times.length > 1) this.times.splice(idx, 1);
                     }
                 }">
                <h2 class="font-extrabold text-slate-900 mb-3">+ Add Medicine Schedule</h2>
                <form method="POST" action="{{ route('meds.schedules.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Resident *</label>
                        <select name="resident_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($activeResidents as $res)
                                <option value="{{ $res->id }}" @selected(old('resident_id') == $res->id)>{{ $res->full_name }} ({{ $res->room_number ?? 'Resident' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Medicine Name *</label>
                        <input type="text" name="medicine_name" value="{{ old('medicine_name') }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Dosage *</label>
                            <input type="text" name="dosage" value="{{ old('dosage') }}" placeholder="1 Tablet" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Food Relation *</label>
                            <select name="meal_relation" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach ($mealRelations as $key => $label)
                                    <option value="{{ $key }}" @selected(old('meal_relation') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Frequency: Daily / Weekly / Monthly -->
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Frequency *</label>
                        <select name="frequency" x-model="frequency" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach ($frequencies as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Weekly Day Checkboxes -->
                    <div x-show="frequency === 'weekly'" x-transition class="bg-kanivu-50/70 border border-kanivu-100 rounded-xl p-3">
                        <p class="text-[11px] font-bold text-kanivu-800 mb-2">Select Day(s) of Week *</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($weekdays as $dayKey => $dayLabel)
                                <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-kanivu-200 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="days_of_week[]" value="{{ $dayKey }}"
                                           @checked(in_array($dayKey, (array) old('days_of_week', []), true))
                                           class="rounded border-slate-300 text-kanivu-700">
                                    <span>{{ $dayLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Monthly Day Selector -->
                    <div x-show="frequency === 'monthly'" x-transition class="bg-amber-50/70 border border-amber-200 rounded-xl p-3">
                        <label class="block text-[11px] font-bold text-amber-900 mb-1">Day of Month *</label>
                        <select name="day_of_month" class="w-full rounded-lg border border-amber-300 px-3 py-2 text-sm bg-white">
                            @for ($d = 1; $d <= 31; $d++)
                                <option value="{{ $d }}" @selected((int) old('day_of_month', 1) === $d)>Day {{ $d }} of every month</option>
                            @endfor
                        </select>
                        <p class="text-[10px] text-amber-800 mt-1">Shorter months (like February) automatically use the last day of the month.</p>
                    </div>

                    <!-- Multiple Times per Day -->
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-bold text-slate-700">Time Slot(s) *</label>
                            <div class="flex items-center gap-1">
                                <button type="button" @click="setPreset(1)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300">1&times;</button>
                                <button type="button" @click="setPreset(2)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300">2&times;</button>
                                <button type="button" @click="setPreset(3)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300">3&times;</button>
                                <button type="button" @click="setPreset(4)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-700 hover:bg-emerald-50 hover:border-emerald-300">4&times;</button>
                            </div>
                        </div>

                        <template x-for="(timeVal, idx) in times" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="time" :name="'administration_times[' + idx + ']'" x-model="times[idx]" required
                                       class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                <button type="button" x-show="times.length > 1" @click="removeTime(idx)"
                                        class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100"
                                        title="Remove time">&times;</button>
                            </div>
                        </template>

                        <button type="button" @click="addTime()" x-show="times.length < 8"
                                class="w-full py-1.5 rounded-lg border border-dashed border-emerald-400 bg-white text-emerald-700 text-xs font-bold hover:bg-emerald-50 transition">
                            + Add Another Time
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Start Date *</label>
                            <input type="date" name="start_date" value="{{ old('start_date', today()->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">End Date</label>
                            <input type="date" name="end_date" value="{{ old('end_date') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Instructions</label>
                        <textarea name="instructions" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('instructions') }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold">Add Schedule</button>
                </form>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="font-extrabold text-slate-900 mb-3">+ Add Resident</h2>
                <form method="POST" action="{{ route('meds.residents.store') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Full Name *</label>
                        <input type="text" name="full_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Age</label>
                            <input type="number" name="age" min="1" max="120" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Gender *</label>
                            <select name="gender" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                @foreach ($genders as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Room/Ward</label>
                            <input type="text" name="room_number" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Health Conditions</label>
                        <input type="text" name="health_conditions" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Allergies</label>
                        <input type="text" name="allergies" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Emergency Contact</label>
                        <input type="text" name="emergency_contact" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold">Add Resident</button>
                </form>
            </div>
        </div>

        <!-- Right: Residents & Schedules -->
        <div class="lg:col-span-8 space-y-5">
            @foreach ($residents as $resident)
                <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 {{ !$resident->is_active ? 'opacity-65' : '' }}">
                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-extrabold text-slate-900">{{ $resident->full_name }}</h3>
                                <span class="text-xs px-2 py-0.5 rounded-full {{ $resident->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }} font-bold">
                                    {{ $resident->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                @if ($resident->room_number)
                                    <span class="text-xs text-slate-500 font-semibold">{{ $resident->room_number }}</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-600 mt-1">
                                {{ $resident->age ? $resident->age . ' yrs' : '' }} &bull; {{ ucfirst($resident->gender) }}
                                @if ($resident->health_conditions) &bull; {{ $resident->health_conditions }} @endif
                            </p>
                            @if ($resident->allergies)
                                <p class="text-xs font-bold text-rose-700 mt-0.5">Allergies: {{ $resident->allergies }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('meds.residents.toggle', $resident) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="px-3 py-1 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                                {{ $resident->is_active ? 'Mark Inactive' : 'Reactivate' }}
                            </button>
                        </form>
                    </div>

                    <div class="space-y-2">
                        @forelse ($resident->medicineSchedules as $sched)
                            @php
                                $log = $todayLogs->get($sched->id);
                                $dueToday = $sched->isDueOnDate($now);
                            @endphp
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ !$dueToday ? 'opacity-75' : '' }}">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-extrabold bg-white border border-slate-200 px-2 py-0.5 rounded">{{ $sched->formattedTime() }}</span>
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ ($sched->frequency ?? 'daily') === 'daily' ? 'bg-slate-200 text-slate-700' : (($sched->frequency ?? 'daily') === 'weekly' ? 'bg-kanivu-100 text-kanivu-800' : 'bg-amber-100 text-amber-800') }}">
                                            {{ $sched->frequencyLabel() }}
                                        </span>
                                        <span class="font-bold text-sm text-slate-900">{{ $sched->medicine_name }}</span>
                                        <span class="text-xs text-slate-600">({{ $sched->dosage }})</span>
                                        <span class="text-xs font-semibold text-kanivu-700">{{ $sched->mealRelationLabel() }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        From {{ $sched->start_date->format('d M Y') }}
                                        {{ $sched->end_date ? 'to ' . $sched->end_date->format('d M Y') : '(Ongoing)' }}
                                        @if (! $dueToday)
                                            &bull; <span class="font-semibold text-slate-500">Not scheduled today</span>
                                        @elseif ($log)
                                            &bull; <span class="font-bold {{ $log->status === 'given' ? 'text-emerald-700' : 'text-rose-700' }}">Today: {{ strtoupper($log->status) }}</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="{{ route('meds.schedules.log', $sched) }}">
                                        @csrf <input type="hidden" name="status" value="given">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-bold">Given</button>
                                    </form>
                                    <form method="POST" action="{{ route('meds.schedules.log', $sched) }}">
                                        @csrf <input type="hidden" name="status" value="skipped">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 text-xs font-bold">Skip</button>
                                    </form>
                                    <form method="POST" action="{{ route('meds.schedules.destroy', $sched) }}" onsubmit="return confirm('Delete this schedule?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2 py-1 text-xs font-bold text-rose-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500">No medicines scheduled for this resident.</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

