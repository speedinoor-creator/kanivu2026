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

        @forelse ($dueNow as $sched)
            <div class="bg-amber-50 border-2 border-amber-300 rounded-2xl p-4 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-200 text-amber-950 text-xs font-extrabold">{{ $sched->formattedTime() }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-amber-200 text-slate-700 text-xs font-bold">{{ $sched->mealRelationLabel() }}</span>
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900">{{ filled($sched->resident->application_number) ? $sched->resident->application_number.' - ' : '' }}{{ $sched->resident->full_name }}</h3>
                    <p class="text-sm font-bold text-emerald-800">{{ $sched->medicine_name }} — {{ $sched->dosage }}</p>
                </div>
                @can('manage-qr-meds')
                    <div class="flex sm:flex-col gap-2 shrink-0">
                        <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                            @csrf
                            <input type="hidden" name="status" value="given">
                            <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold">
                                &#10003; Given
                            </button>
                        </form>
                        <form method="POST" action="{{ route('qr.meds.schedules.log', $sched) }}">
                            @csrf
                            <input type="hidden" name="status" value="skipped">
                            <button type="submit" class="w-full px-5 py-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-bold">
                                Skipped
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
                            <span class="text-xs font-semibold text-kanivu-700">{{ $sched->mealRelationLabel() }}</span>
                            <span class="text-xs text-slate-500">&bull; {{ filled($sched->resident->application_number) ? $sched->resident->application_number.' - ' : '' }}{{ $sched->resident->full_name }}</span>
                        </div>
                        <p class="text-sm font-bold text-slate-900">{{ $sched->medicine_name }} <span class="font-normal text-slate-600">({{ $sched->dosage }})</span></p>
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

