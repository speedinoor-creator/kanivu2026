@extends('layouts.portal', ['portalPage' => 'qr-meds'])

@section('title', 'QR Live Medicine Board • KANIVU Trust')

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="{ showAddMedicine: false }">
    <div class="bg-gradient-to-r from-emerald-700 to-teal-700 text-white rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider bg-white/20 px-2.5 py-1 rounded-full">QR Caretaker Medicine Portal</span>
            <h1 class="text-xl font-extrabold mt-2">Live Medicine Administration</h1>
            <p class="text-xs text-emerald-100">Current Time: <span class="font-bold">{{ $now->format('d M Y • h:i A') }} (IST)</span> • Highlighting doses within &plusmn;60 mins</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('manage-qr-meds')
                <button @click="showAddMedicine = !showAddMedicine" type="button" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold">
                    + Add Medicine
                </button>
            @endcan
            @can('view-meds')
                <a href="{{ route('meds.index') }}" class="px-3.5 py-2 rounded-xl bg-white text-emerald-800 text-xs font-extrabold">
                    Residents &amp; Full Setup &rarr;
                </a>
            @endcan
        </div>
    </div>

@can('manage-qr-meds')
    <!-- Quick Add Medicine Drawer on QR Portal -->
    <div x-show="showAddMedicine" x-transition
         x-data="{
             frequency: 'daily',
             slots: [{ time: '{{ $now->format('H:i') }}', dosage: '', mealRelation: @js(old('meal_relations.0', 'before_food')) }],
             setPreset(n) {
                 const presetTimes = {
                     1: ['08:00'],
                     2: ['08:00', '20:00'],
                     3: ['08:00', '13:30', '20:30'],
                     4: ['07:00', '12:00', '17:00', '21:30'],
                 };
                 const mealRelation = this.slots[0]?.mealRelation ?? 'before_food';
                 this.slots = presetTimes[n].map(time => ({ time, dosage: '', mealRelation }));
             },
             addTime() {
                 if (this.slots.length < 8) {
                     const previousSlot = this.slots[this.slots.length - 1];
                     this.slots.push({
                         time: previousSlot.time,
                         dosage: previousSlot.dosage,
                         mealRelation: previousSlot.mealRelation,
                     });
                 }
             },
             removeTime(i) { if (this.slots.length > 1) this.slots.splice(i, 1); }
         }"
         class="bg-white rounded-2xl border border-emerald-200 p-5">
        <h2 class="font-extrabold text-slate-900 mb-3">Add New Medicine Schedule</h2>
        <form method="POST" action="{{ route('qr.meds.schedules.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Resident *</label>
                <select name="resident_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach ($activeResidents as $res)
                        <option value="{{ $res->id }}">{{ filled($res->application_number) ? $res->application_number.' - ' : '' }}{{ $res->full_name }} ({{ $res->room_number ?? 'Resident' }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Medicine Name *</label>
                <input type="text" name="medicine_name" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Frequency *</label>
                <select name="frequency" x-model="frequency" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach ($frequencies as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Start Date *</label>
                <input type="date" name="start_date" value="{{ today()->toDateString() }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div x-show="frequency === 'weekly'" class="sm:col-span-2 bg-kanivu-50/70 border border-kanivu-100 rounded-xl p-3">
                <p class="text-[11px] font-bold text-kanivu-800 mb-2">Day(s) of Week *</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($weekdays as $dayKey => $dayLabel)
                        <label class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-kanivu-200 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="days_of_week[]" value="{{ $dayKey }}" class="rounded border-slate-300 text-kanivu-700">
                            <span>{{ $dayLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div x-show="frequency === 'monthly'" class="sm:col-span-2 bg-amber-50/70 border border-amber-200 rounded-xl p-3">
                <label class="block text-[11px] font-bold text-amber-900 mb-1">Day of Month *</label>
                <select name="day_of_month" class="w-full rounded-lg border border-amber-300 px-3 py-2 text-sm bg-white">
                    @for ($d = 1; $d <= 31; $d++)
                        <option value="{{ $d }}">Day {{ $d }} of every month</option>
                    @endfor
                </select>
            </div>
            <div class="sm:col-span-2 bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label class="text-xs font-bold text-slate-700">Time Slot(s) *</label>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="setPreset(1)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold">1&times;</button>
                        <button type="button" @click="setPreset(2)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold">2&times;</button>
                        <button type="button" @click="setPreset(3)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold">3&times;</button>
                        <button type="button" @click="setPreset(4)" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold">4&times;</button>
                        <button type="button" x-show="slots.length < 8" @click="addTime()" class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">+ Time</button>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <template x-for="(slot, idx) in slots" :key="idx">
                        <div class="grid grid-cols-1 min-[381px]:grid-cols-[repeat(3,minmax(0,1fr))_auto] items-end gap-2">
                            <label class="min-w-0">
                                <span class="mb-1 block text-[10px] font-bold text-slate-500">Time</span>
                                <input type="time" :name="'administration_times[' + idx + ']'" x-model="slot.time" required class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            </label>
                            <label class="min-w-0">
                                <span class="mb-1 block text-[10px] font-bold text-slate-500">Dosage *</span>
                                <input type="text" :name="'dosages[' + idx + ']'" x-model="slot.dosage" required maxlength="80" placeholder="1, 1/2, 0.5, 5ml" class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                            </label>
                            <label class="min-w-0">
                                <span class="mb-1 block text-[10px] font-bold text-slate-500">Food Relation *</span>
                                <select :name="'meal_relations[' + idx + ']'" x-model="slot.mealRelation" required class="w-full min-w-0 rounded-lg border border-slate-300 px-3 py-1.5 text-sm bg-white">
                                    @foreach ($mealRelations as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <button type="button" x-show="slots.length > 1" @click="removeTime(idx)" class="mb-0.5 px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold">&times;</button>
                        </div>
                    </template>
                </div>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-600 mb-1">Special Instructions</label>
                <input type="text" name="instructions" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Save Medicine Schedule</button>
            </div>
        </form>
    </div>
@endcan

    <!-- DUE AROUND NOW SECTION -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <span class="h-3 w-3 rounded-full bg-amber-500 animate-pulse"></span>
                Due Around Now ({{ $dueNow->count() }})
            </h2>
            @if ($overdueUnlogged->isNotEmpty())
                <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold">{{ $overdueUnlogged->count() }} Overdue Today</span>
            @endif
        </div>

        @forelse ($dueNow as $sched)
            <div class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-4 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-200 text-amber-950 text-xs font-extrabold">{{ $sched->formattedTime() }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-white border border-amber-200 text-[10px] font-bold text-kanivu-800">{{ $sched->frequencyLabel() }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-amber-200 text-slate-700 text-xs font-bold">{{ $sched->mealRelationLabel() }}</span>
                        @if ($sched->resident->room_number)
                            <span class="text-xs font-semibold text-slate-500">{{ $sched->resident->room_number }}</span>
                        @endif
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">{{ filled($sched->resident->application_number) ? $sched->resident->application_number.' - ' : '' }}{{ $sched->resident->full_name }}</h3>
                    <p class="text-sm font-bold text-emerald-800">{{ $sched->medicine_name }} — {{ $sched->dosage }}</p>
                    @if ($sched->resident->allergies && strtolower($sched->resident->allergies) !== 'none known')
                        <p class="text-xs font-bold text-rose-700">Allergy Alert: {{ $sched->resident->allergies }}</p>
                    @endif
                    @if ($sched->instructions)
                        <p class="text-xs text-slate-600">{{ $sched->instructions }}</p>
                    @endif
                </div>
                @can('manage-qr-meds')
                    <div class="flex sm:flex-col gap-2 shrink-0">
                        <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                            @csrf
                            <input type="hidden" name="status" value="given">
                            <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                                &#10003; Mark Given
                            </button>
                        </form>
                        <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                            @csrf
                            <input type="hidden" name="status" value="skipped">
                            <button type="submit" class="w-full px-5 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-bold">
                                Skip Dose
                            </button>
                        </form>
                    </div>
                @endcan
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-5 text-sm text-slate-500">
                No unlogged medicines are due in the immediate &plusmn;60 minute window. Check the full schedule below.
            </div>
        @endforelse
    </div>

    <!-- FULL DAILY SCHEDULE -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-extrabold text-slate-900">Full Daily Schedule ({{ today()->format('d M Y') }})</h2>
            <span class="text-xs font-bold text-slate-500">{{ $todaySchedules->count() }} total doses</span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse ($todaySchedules as $sched)
                @php
                    $log = $todayLogs->get($sched->id);
                    $isDueWindow = $sched->isDueAround($now, 60);
                @endphp
                <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $isDueWindow && !$log ? 'bg-amber-50/50' : '' }}">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-extrabold text-slate-900 bg-slate-100 px-2.5 py-0.5 rounded-md">{{ $sched->formattedTime() }}</span>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ ($sched->frequency ?? 'daily') === 'daily' ? 'bg-slate-100 text-slate-600' : (($sched->frequency ?? 'daily') === 'weekly' ? 'bg-kanivu-100 text-kanivu-800' : 'bg-amber-100 text-amber-800') }}">{{ $sched->frequencyLabel() }}</span>
                            <span class="text-xs font-semibold text-kanivu-700">{{ $sched->mealRelationLabel() }}</span>
                            <span class="text-xs text-slate-500">&bull; {{ filled($sched->resident->application_number) ? $sched->resident->application_number.' - ' : '' }}{{ $sched->resident->full_name }} ({{ $sched->resident->room_number ?? 'Ward' }})</span>
                        </div>
                        <p class="text-sm font-bold text-slate-900">{{ $sched->medicine_name }} <span class="font-normal text-slate-600">({{ $sched->dosage }})</span></p>
                        @if ($log)
                            <p class="text-xs font-semibold {{ $log->status === 'given' ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ strtoupper($log->status) }} at {{ $log->administered_at?->format('h:i A') }}
                                by {{ $log->administrator?->name ?? 'Staff' }}
                            </p>
                        @endif
                    </div>

                    @can('manage-qr-meds')
                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                                @csrf
                                <input type="hidden" name="status" value="given">
                                <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold {{ $log?->status === 'given' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100' }}">
                                    Given
                                </button>
                            </form>
                            <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                                @csrf
                                <input type="hidden" name="status" value="skipped">
                                <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold {{ $log?->status === 'skipped' ? 'bg-rose-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                    Skipped
                                </button>
                            </form>
                        </div>
                    @endcan
                </div>
            @empty
                <div class="p-6 text-center text-sm text-slate-500">No active medicine schedules configured for today.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

