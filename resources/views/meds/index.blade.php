@extends('layouts.portal', ['portalPage' => 'meds'])

@section('title', 'Medicine Management & Residents • KANIVU Trust')

@section('content')
@php
    $residentFormDefaults = [
        'id' => null,
        'photo_url' => null,
        'application_number' => '',
        'full_name' => '',
        'name_ml' => '',
        'age' => '',
        'gender' => 'female',
        'category' => '',
        'address' => '',
        'room_number' => '',
        'education' => '',
        'guardian_name' => '',
        'guardian_relationship' => '',
        'guardian_address' => '',
        'guardian_phone' => '',
        'occupation' => '',
        'monthly_income' => '',
        'health_conditions' => '',
        'allergies' => '',
        'identification_marks' => '',
        'joining_reason' => '',
        'emergency_contact' => '',
        'declarant_name' => '',
        'declaration_date' => '',
        'office_care_of' => '',
    ];
    $initialResidentForm = $residentFormDefaults;
    foreach ($residentFormDefaults as $field => $default) {
        if (! in_array($field, ['id', 'photo_url'], true)) {
            $initialResidentForm[$field] = old($field, $default);
        }
    }
    $initialResidentForm['id'] = old('_resident_id');
@endphp
<div class="space-y-5" x-data="{
    residentForm: @js($initialResidentForm),
    residentFormDefaults: @js($residentFormDefaults),
    resetResidentForm() {
        this.residentForm = { ...this.residentFormDefaults };
    },
    editResident(resident) {
        this.residentForm = { ...this.residentFormDefaults, ...resident };
        this.$refs.resident.showModal();
    },
}">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl">Residents &amp; Medicine Schedules</h1>
            <p class="mt-1 text-sm text-slate-600">Select a resident to view their details, medicines and daily records.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-sm font-bold">
            @can('view-qr-meds')
                <a href="{{ route('qr.meds') }}" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-emerald-800 hover:bg-emerald-100">Live QR Medicine View &rarr;</a>
            @endcan
            @can('manage-meds')
                <button type="button" aria-haspopup="dialog" aria-controls="add-resident" @click="resetResidentForm(); $refs.resident.showModal()"
                        class="cursor-pointer rounded-xl border border-kanivu-200 bg-white px-4 py-2.5 text-kanivu-700 hover:bg-kanivu-50">+ Add Resident</button>
                <button type="button" aria-haspopup="dialog" aria-controls="add-schedule" @click="$refs.schedule.showModal()"
                        @disabled($activeResidents->isEmpty())
                        class="cursor-pointer rounded-xl bg-kanivu-700 px-4 py-2.5 text-white hover:bg-kanivu-900 disabled:cursor-not-allowed disabled:opacity-50">+ Add Medicine Schedule</button>
            @endcan
        </div>
    </header>

    @can('manage-meds')
        @if ($activeResidents->isEmpty())
            <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Add or reactivate a resident before creating a medicine schedule.</p>
        @endif
        @include('meds.forms')
    @endcan

    <section id="residents" class="@container scroll-mt-20 overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4 sm:p-5">
            <h2 class="flex items-center gap-2 font-extrabold text-slate-900">
                Resident directory
                <span class="rounded-full bg-kanivu-50 px-2.5 py-1 text-xs font-bold text-kanivu-700">{{ $residents->total() }}</span>
            </h2>
            <form method="GET" action="{{ route('meds.index') }}#residents" class="flex min-w-0 grow flex-wrap items-center justify-end gap-2 text-sm">
                <label class="relative min-w-0 grow basis-48 @4xl:max-w-xs">
                    <span class="sr-only">Search by name or room</span>
                    <svg class="absolute top-3 left-3 size-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search name or room" maxlength="150" class="h-10 w-full rounded-xl border border-slate-300 pr-3 pl-9">
                </label>
                <select name="status" aria-label="Resident status" class="h-10 rounded-xl border border-slate-300 bg-white px-2">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
                <select name="sort" aria-label="Sort residents" class="h-10 rounded-xl border border-slate-300 bg-white px-2">
                    @foreach (['name' => 'Name A–Z', 'name_desc' => 'Name Z–A', 'room' => 'Room / ward', 'age' => 'Oldest first', 'newest' => 'Newest first'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('sort') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-10 cursor-pointer rounded-xl bg-kanivu-700 px-4 font-bold text-white hover:bg-kanivu-900">Search</button>
                <a href="{{ route('meds.index') }}" class="px-1 text-xs font-bold text-kanivu-700 hover:underline">Reset</a>
            </form>
        </div>

        <div class="hidden grid-cols-[minmax(0,2fr)_1fr_6rem_7rem_auto_1rem] gap-4 border-b border-slate-200 bg-slate-50 px-5 py-3 text-xs font-bold tracking-wide text-slate-600 uppercase @2xl:grid">
            <span>Resident</span><span>Room / Ward</span><span>Status</span><span>Schedules</span><span>Actions</span><span></span>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse ($residents as $resident)
                <details class="group" {{ session('open_resident') === $resident->id ? 'open' : '' }}>
                    @php
                        $editResidentForm = $resident->only([
                            'id',
                            'application_number',
                            'full_name',
                            'name_ml',
                            'age',
                            'gender',
                            'category',
                            'address',
                            'room_number',
                            'education',
                            'guardian_name',
                            'guardian_relationship',
                            'guardian_address',
                            'guardian_phone',
                            'occupation',
                            'monthly_income',
                            'health_conditions',
                            'allergies',
                            'identification_marks',
                            'joining_reason',
                            'emergency_contact',
                            'declarant_name',
                            'office_care_of',
                        ]);
                        $editResidentForm['photo_url'] = $resident->photo_path
                            ? Storage::disk('public')->url($resident->photo_path)
                            : null;
                        $editResidentForm['declaration_date'] = $resident->declaration_date?->format('Y-m-d') ?? '';
                    @endphp
                    <summary class="grid cursor-pointer list-none grid-cols-[minmax(0,1fr)_auto_auto_1rem] items-center gap-x-3 gap-y-2 px-4 py-4 hover:bg-slate-50 group-open:bg-kanivu-50/50 @2xl:grid-cols-[minmax(0,2fr)_1fr_6rem_7rem_auto_1rem] @2xl:gap-4 @2xl:px-5 [&::-webkit-details-marker]:hidden">
                        <span class="min-w-0 wrap-anywhere">
                            <span class="flex items-center gap-3">
                                @if ($resident->photo_path)
                                    <img src="{{ Storage::disk('public')->url($resident->photo_path) }}" alt="{{ $resident->full_name }}" class="size-12 shrink-0 rounded-lg object-cover">
                                @endif
                                <span>
                                    <span class="block text-sm font-extrabold text-slate-900 sm:text-base">{{ $resident->full_name }}</span>
                                    @if (filled($resident->application_number))
                                        <span class="mt-0.5 block text-xs font-semibold text-kanivu-700">Reg. No. {{ $resident->application_number }}</span>
                                    @endif
                                    @if ($resident->name_ml)
                                        <span class="block text-xs text-slate-600">{{ $resident->name_ml }}</span>
                                    @endif
                                </span>
                            </span>
                            @if ($resident->allergies)
                                <span class="mt-0.5 block text-xs font-semibold text-rose-700">Allergies: {{ $resident->allergies }}</span>
                            @endif
                        </span>
                        <span class="col-start-1 row-start-2 text-sm wrap-anywhere text-slate-600 @2xl:col-auto @2xl:row-auto">{{ $resident->room_number ?: 'Room unassigned' }}</span>
                        <span class="col-start-2 row-start-1 w-fit rounded-full px-2.5 py-1 text-xs font-bold @2xl:col-auto @2xl:row-auto {{ $resident->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $resident->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        <span class="col-start-2 row-start-2 text-xs font-bold text-kanivu-700 @2xl:col-auto @2xl:row-auto">{{ $resident->medicineSchedules->count() }} {{ Str::plural('schedule', $resident->medicineSchedules->count()) }}</span>
                        @can('manage-meds')
                            <div class="col-start-3 row-span-2 row-start-1 flex flex-wrap items-center justify-end gap-1 @2xl:col-auto @2xl:row-auto">
                                <button type="button" @click.stop="editResident(@js($editResidentForm))" aria-label="Edit {{ $resident->full_name }}" class="cursor-pointer rounded-lg border border-kanivu-200 px-2.5 py-1 text-xs font-bold text-kanivu-700 hover:bg-kanivu-50">Edit</button>
                                @if ($resident->is_active)
                                    <a href="{{ route('meds.index', ['resident_id' => $resident->id]) }}#add-schedule" @click.stop="true"
                                       aria-label="Add medicine for {{ $resident->full_name }}" class="rounded-lg bg-kanivu-700 px-2.5 py-1 text-xs font-bold text-white hover:bg-kanivu-900">Add Medicine</a>
                                @else
                                    <span aria-disabled="true" title="Reactivate this resident before adding medicine" class="cursor-not-allowed rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-400">Add Medicine</span>
                                @endif
                            </div>
                        @endcan
                        <svg class="col-start-4 row-span-2 row-start-1 size-4 text-slate-500 transition-transform group-open:rotate-180 @2xl:col-auto @2xl:row-auto" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div class="space-y-4 px-4 pt-3 pb-5 sm:px-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="text-sm text-slate-600">
                                <p>{{ $resident->age ? $resident->age.' yrs · ' : '' }}{{ ucfirst($resident->gender) }}</p>
                            </div>
                            @can('manage-meds')
                                <form method="POST" action="{{ route('meds.residents.toggle', $resident) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="px-3 py-1 rounded-lg border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                                        {{ $resident->is_active ? 'Mark Inactive' : 'Reactivate' }}
                                    </button>
                                </form>
                            @endcan
                        </div>
                        @php
                            $applicationDetails = [
                                'Application / Form No' => $resident->application_number,
                                'Address' => $resident->address,
                                'Guardian' => trim(implode(' / ', array_filter([$resident->guardian_name, $resident->guardian_relationship]))),
                                'Guardian Address' => $resident->guardian_address,
                                'Guardian Phone' => $resident->guardian_phone,
                                'Job / Occupation' => $resident->occupation,
                                'Monthly Income' => $resident->monthly_income,
                                'Category' => $resident->category,
                                'Health Condition' => $resident->health_conditions,
                                'Education' => $resident->education,
                                'Identification Marks' => $resident->identification_marks,
                                'Reason for Joining' => $resident->joining_reason,
                                'Emergency Contact' => $resident->emergency_contact,
                                'Declarant Name' => $resident->declarant_name,
                                'Declaration Date' => $resident->declaration_date?->format('d M Y'),
                                'Office Use: C/O' => $resident->office_care_of,
                            ];
                        @endphp
                        <div class="grid gap-4 @md:grid-cols-[auto_minmax(0,1fr)]">
                            @if ($resident->photo_path)
                                <img src="{{ Storage::disk('public')->url($resident->photo_path) }}" alt="{{ $resident->full_name }}" class="max-h-64 w-40 rounded-xl object-cover">
                            @endif
                            <dl class="grid min-w-0 gap-3 text-sm @sm:grid-cols-2">
                                @foreach ($applicationDetails as $label => $value)
                                    @if (filled($value))
                                        <div class="wrap-anywhere">
                                            <dt class="text-xs font-bold text-slate-500">{{ $label }}</dt>
                                            <dd class="text-slate-700">{{ $value }}</dd>
                                        </div>
                                    @endif
                                @endforeach
                            </dl>
                        </div>
                        <div class="space-y-2">
                            @forelse ($resident->medicineSchedules as $sched)
                                @php
                                    $log = $todayLogs->get($sched->id);
                                    $dueToday = $sched->isDueOnDate($now);
                                @endphp
                                <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 flex flex-col @3xl:flex-row @3xl:items-center @3xl:justify-between gap-3 {{ !$dueToday ? 'opacity-75' : '' }}">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-xs font-semibold text-slate-500">{{ filled($resident->application_number) ? $resident->application_number.' - ' : '' }}{{ $resident->full_name }}</span>
                                            <span class="text-xs font-extrabold bg-white border border-slate-200 px-2 py-0.5 rounded">{{ $sched->formattedTime() }}</span>
                                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ ($sched->frequency ?? 'daily') === 'daily' ? 'bg-slate-200 text-slate-700' : (($sched->frequency ?? 'daily') === 'weekly' ? 'bg-kanivu-100 text-kanivu-800' : 'bg-amber-100 text-amber-800') }}">
                                                {{ $sched->frequencyLabel() }}
                                            </span>
                                            <span class="font-bold text-sm wrap-anywhere text-slate-900">{{ $sched->medicine_name }}</span>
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
                                    @can('manage-meds')
                                        <div class="flex flex-wrap items-center gap-2">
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
                                    @endcan
                                </div>
                            @empty
                                <p class="text-xs text-slate-500">No medicines scheduled for this resident.</p>
                            @endforelse
                        </div>
                    </div>
                </details>
            @empty
                <div class="p-8 text-center text-sm text-slate-600">
                    @if ($search !== '' || request()->filled('status') || $residents->currentPage() > 1)
                        No residents found. <a href="{{ route('meds.index') }}" class="font-bold text-kanivu-700 hover:underline">Show all residents</a>
                    @else
                        No residents have been added yet.
                    @endif
                </div>
            @endforelse
        </div>
        @if ($residents->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $residents->onEachSide(1)->links() }}</div>
        @endif
    </section>
</div>
@endsection

