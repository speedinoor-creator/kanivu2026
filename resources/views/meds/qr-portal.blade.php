@extends('layouts.portal', ['portalPage' => 'qr-meds'])

@section('title', 'QR Live Medicine Board • KANIVU Trust')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-gradient-to-r from-emerald-700 to-teal-700 text-white rounded-2xl p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider bg-white/20 px-2.5 py-1 rounded-full">QR Caretaker Medicine Portal</span>
            <h1 class="text-xl font-extrabold mt-2">Live Medicine Administration</h1>
            <p class="text-xs text-emerald-100">Current Time: <span class="font-bold">{{ $now->format('d M Y • h:i A') }} (IST)</span> • Highlighting doses within &plusmn;60 mins</p>
        </div>
    </div>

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

        @php
            $dueByResident = $dueNow->groupBy('resident_id');
        @endphp
        @forelse ($dueByResident as $residentDoses)
            @php
                $resident = $residentDoses->first()->resident;
                $dueCount = $residentDoses->count();
            @endphp
            <details class="overflow-hidden rounded-2xl border-2 border-amber-300 bg-amber-50 shadow-xs">
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-4">
                    <span class="text-base font-extrabold text-slate-900">
                        {{ filled($resident->application_number) ? $resident->application_number.' - ' : '' }}{{ $resident->full_name }}
                    </span>
                    <span class="flex items-center gap-3">
                        <span class="rounded-full bg-amber-200 px-3 py-1 text-xs font-extrabold text-amber-950">
                            {{ $dueCount }} {{ $dueCount === 1 ? 'dose' : 'doses' }} due
                        </span>
                        <span aria-hidden="true" class="text-sm font-extrabold text-amber-950">▼</span>
                    </span>
                </summary>
                <div class="space-y-3 border-t border-amber-200 p-4">
                    @foreach ($residentDoses as $sched)
                        <article class="flex flex-col gap-3 rounded-xl border border-amber-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 space-y-1">
                                <h3 class="font-extrabold text-slate-900">{{ $sched->medicine_name }}</h3>
                                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-700">
                                    <span><strong>Time:</strong> {{ $sched->formattedTime() }}</span>
                                    <span><strong>Dosage:</strong> {{ $sched->dosage }}</span>
                                    <span><strong>Food:</strong> {{ $sched->mealRelationLabel() }}</span>
                                </div>
                            </div>
                            @can('manage-qr-meds')
                                <div class="flex shrink-0 gap-2">
                                    <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="given">
                                        <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-extrabold text-white hover:bg-emerald-700">
                                            Given
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="skipped">
                                        <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-100">
                                            Skipped
                                        </button>
                                    </form>
                                </div>
                            @endcan
                        </article>
                    @endforeach
                </div>
            </details>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-5 text-sm text-slate-500">
                No unlogged medicines are due in the immediate &plusmn;60 minute window. Check the full schedule below.
            </div>
        @endforelse
    </div>

    <!-- FULL DAY SCHEDULE -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-extrabold text-slate-900">Full Day Schedule ({{ today()->format('d M Y') }})</h2>
            <span class="text-xs font-bold text-slate-500">{{ $todaySchedules->count() }} total doses</span>
        </div>

        <div class="divide-y divide-slate-100">
            @php
                $schedulesByResident = $todaySchedules->groupBy('resident_id');
            @endphp
            @forelse ($schedulesByResident as $residentSchedules)
                @php
                    $resident = $residentSchedules->first()->resident;
                    $pendingCount = $residentSchedules->filter(fn ($schedule) => ! $todayLogs->has($schedule->id))->count();
                @endphp
                <details open class="border-b border-slate-100 last:border-b-0">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 bg-white p-4">
                        <span class="text-sm font-extrabold text-slate-900">
                            {{ filled($resident->application_number) ? $resident->application_number.' - ' : '' }}{{ $resident->full_name }}
                        </span>
                        <span class="flex items-center gap-3">
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                                {{ $residentSchedules->count() }} total · {{ $pendingCount }} pending
                            </span>
                            <span aria-hidden="true" class="text-sm font-extrabold text-slate-500">▼</span>
                        </span>
                    </summary>
                    <ol class="space-y-2 bg-slate-50 p-3 sm:p-4">
                        @foreach ($residentSchedules as $sched)
                            @php
                                $log = $todayLogs->get($sched->id);
                                $isDueWindow = $sched->isDueAround($now, 60);
                            @endphp
                            <li class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:flex-row sm:items-center sm:justify-between {{ $isDueWindow && ! $log ? 'border-amber-300 bg-amber-50/60' : '' }}">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-kanivu-100 text-xs font-extrabold text-kanivu-800">{{ $loop->iteration }}</span>
                                        <h3 class="font-extrabold text-slate-900">{{ $sched->medicine_name }}</h3>
                                        <span class="rounded-md bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-800">{{ $sched->formattedTime() }}</span>
                                    </div>
                                    <div class="flex flex-wrap gap-x-4 gap-y-1 pl-8 text-xs text-slate-700">
                                        <span><strong>Dosage:</strong> {{ $sched->dosage }}</span>
                                        <span><strong>Food:</strong> {{ $sched->mealRelationLabel() }}</span>
                                        <span class="font-bold {{ $log?->status === 'given' ? 'text-emerald-700' : ($log?->status === 'skipped' ? 'text-rose-700' : 'text-amber-700') }}">
                                            Status: {{ $log ? ucfirst($log->status) : 'Pending' }}
                                        </span>
                                    </div>
                                </div>
                                @can('manage-qr-meds')
                                    <div class="flex shrink-0 gap-2">
                                        <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="given">
                                            <button type="submit" class="rounded-xl px-3.5 py-2 text-xs font-bold {{ $log?->status === 'given' ? 'bg-emerald-700 text-white' : 'border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                                Given
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="skipped">
                                            <button type="submit" class="rounded-xl px-3.5 py-2 text-xs font-bold {{ $log?->status === 'skipped' ? 'bg-rose-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                                                Skipped
                                            </button>
                                        </form>
                                    </div>
                                @endcan
                            </li>
                        @endforeach
                    </ol>
                </details>
            @empty
                <div class="p-6 text-center text-sm text-slate-500">No active medicine schedules configured for today.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

