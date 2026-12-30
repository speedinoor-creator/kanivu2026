@php
    $mealStyles = [
        'breakfast' => 'border-amber-400 bg-amber-50 text-amber-900',
        'lunch' => 'border-emerald-500 bg-emerald-50 text-emerald-900',
        'dinner' => 'border-blue-400 bg-blue-50 text-blue-900',
        'tea_snacks' => 'border-violet-400 bg-violet-50 text-violet-900',
        'full_day' => 'border-kanivu-400 bg-kanivu-50 text-kanivu-900',
    ];
@endphp

<section id="meal-calendar" aria-label="Meal bookings for {{ $currentMonth->format('F Y') }}"
         class="@container scroll-mt-20 overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <div class="flex flex-wrap items-center justify-between gap-1.5 px-2.5 py-2.5 sm:px-4">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-base @min-[28rem]:text-lg font-extrabold tracking-tight text-slate-900">{{ $currentMonth->format('F Y') }}</h2>
            <a href="#sponsorships" class="@max-[28rem]:hidden rounded-full bg-kanivu-50 px-3 py-1 text-xs font-bold text-kanivu-700 hover:bg-kanivu-100">
                {{ $activeBookings->count() }} {{ Str::plural('booking', $activeBookings->count()) }}
            </a>
        </div>
        <div class="flex items-center gap-2 text-xs font-bold @max-[50rem]:hidden">
            @foreach ($mealStyles as $meal => $style)
                <span class="rounded-md border-l-[3px] px-2 py-1 {{ $style }}">{{ $meal === 'tea_snacks' ? 'Tea & Snacks' : ucfirst(str_replace('_', ' ', $meal)) }}</span>
            @endforeach
        </div>
        <nav aria-label="Calendar months" class="flex items-center gap-1 text-xs font-bold text-slate-700 sm:text-sm">
            <a href="{{ route('food.index', ['month' => $prevMonth]) }}#meal-calendar" aria-label="Previous month"
               class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 hover:bg-kanivu-50">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg>
            </a>
            <a href="{{ route('food.index') }}#meal-calendar" class="inline-flex h-8 items-center rounded-lg border border-slate-200 px-2.5 hover:bg-kanivu-50">Today</a>
            <a href="{{ route('food.index', ['month' => $nextMonth]) }}#meal-calendar" aria-label="Next month"
               class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 hover:bg-kanivu-50">
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
            </a>
        </nav>
    </div>
    <div class="grid grid-cols-7 border-y border-slate-200 bg-slate-50 py-1.5 text-center text-xs font-extrabold text-slate-600 @min-[50rem]:text-sm">
        <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
    </div>
    <div class="grid grid-cols-7 gap-px bg-slate-200">
        @foreach ($calendarDays as $cell)
            @php
                $date = $cell['date']->toDateString();
                $count = $cell['items']->count();
            @endphp
            <div x-data class="relative min-w-0 {{ $cell['inMonth'] ? 'bg-white' : 'bg-slate-50' }}">
                <button type="button" @click="$refs.details.showModal()" aria-haspopup="dialog" aria-controls="day-{{ $date }}"
                        aria-label="View donors for {{ $cell['date']->format('j F Y') }}, {{ $count }} {{ Str::plural('booking', $count) }}"
                        class="flex h-full min-h-12 w-full cursor-pointer flex-col items-center gap-0.5 p-0.5 text-left transition-colors hover:bg-kanivu-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-kanivu-700 @min-[50rem]:min-h-[72px] @min-[50rem]:items-start @min-[50rem]:p-1.5 @min-[50rem]:gap-1 {{ $cell['isToday'] ? 'bg-kanivu-50/60 ring-2 ring-inset ring-kanivu-400' : '' }}">
                    <time datetime="{{ $date }}" @if ($cell['isToday']) aria-current="date" @endif
                          class="inline-flex size-6 items-center justify-center rounded-full text-sm font-extrabold tabular-nums {{ $cell['isToday'] ? 'bg-kanivu-700 text-white' : ($cell['inMonth'] ? 'text-slate-900' : 'text-slate-400') }}">
                        {{ $cell['date']->day }}
                    </time>
                    @if ($count)
                        <span class="rounded-full bg-kanivu-100 px-2 text-xs font-bold text-kanivu-900 @min-[50rem]:hidden">{{ $count }}</span>
                        @foreach ($cell['items']->take(2) as $entry)
                            <span title="{{ $entry->mealTypeLabel() }}" class="block w-full rounded-md border-l-[3px] px-1.5 py-1 text-left @max-[50rem]:hidden {{ $mealStyles[$entry->meal_type] ?? $mealStyles['full_day'] }}">
                                <span class="block text-sm leading-tight font-bold wrap-anywhere whitespace-normal text-slate-900">{{ $entry->donor_name }}</span>
                            </span>
                        @endforeach
                        @if ($count > 2)
                            <span class="px-1 text-xs font-bold text-kanivu-700 @max-[50rem]:hidden">+{{ $count - 2 }} more</span>
                        @endif
                    @endif
                </button>
                @can('manage-qr-food')
                    <a href="{{ route('qr.food', ['date' => $date]) }}" aria-label="Quick entry for {{ $cell['date']->format('j F Y') }}" title="Quick entry"
                       class="absolute top-1 right-1 inline-flex size-7 items-center justify-center rounded-lg text-base font-semibold text-slate-500 hover:bg-kanivu-100 hover:text-kanivu-700 @max-[50rem]:hidden">+</a>
                @endcan

                <dialog x-ref="details" id="day-{{ $date }}" aria-labelledby="day-title-{{ $date }}" @click.self="$el.close()"
                        @if (session('updated_day') === $date) x-init="$el.showModal()" @endif
                        class="m-auto max-h-[88dvh] w-[min(35rem,94vw)] overflow-y-auto rounded-2xl bg-white text-slate-900 shadow-xl backdrop:bg-slate-950/50">
                    <div>
                        <header class="sticky top-0 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-5 py-4">
                            <div>
                                <p class="text-xs font-bold text-kanivu-700">Meal sponsorships &middot; {{ $count }} {{ Str::plural('booking', $count) }}</p>
                                <h2 id="day-title-{{ $date }}" class="mt-1 text-lg font-extrabold">{{ $cell['date']->format('l, j F Y') }}</h2>
                            </div>
                            <button type="button" aria-label="Close donor details" @click="$refs.details.close()" class="size-9 shrink-0 cursor-pointer rounded-full bg-slate-100 text-xl hover:bg-slate-200">&times;</button>
                        </header>
                        @if (session('updated_day') === $date)
                            <p class="bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-800">Sponsorship updated.</p>
                        @endif
                        <div class="divide-y divide-slate-200">
                            @forelse ($cell['items'] as $entry)
                                <article class="space-y-3 p-5 text-sm wrap-anywhere">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-xs font-bold text-amber-800">{{ $entry->mealTypeLabel() }}</p>
                                            <h3 class="mt-1 text-base font-extrabold">{{ $entry->donor_name }}</h3>
                                        </div>
                                        @can('manage-food')
                                            <div class="flex shrink-0 items-center gap-2">
                                                <a href="{{ route('food.sponsorships.edit', $entry) }}" aria-label="Edit booking for {{ $entry->donor_name }}"
                                                   class="rounded-lg bg-kanivu-700 px-4 py-2 text-xs font-bold text-white hover:bg-kanivu-900">Edit</a>
                                                <form method="POST" action="{{ route('food.sponsorships.destroy', $entry) }}" onsubmit="return confirm('Are you sure you want to delete this food sponsorship?');">
                                                    @csrf @method('DELETE')
                                                    <input type="hidden" name="month" value="{{ $currentMonth->format('Y-m') }}">
                                                    <input type="hidden" name="search" value="{{ request()->query('search') }}">
                                                    <input type="hidden" name="scope" value="{{ request()->query('scope') }}">
                                                    <input type="hidden" name="sort" value="{{ request()->query('sort') }}">
                                                    <input type="hidden" name="page" value="{{ request()->query('page') }}">
                                                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-50">Delete</button>
                                                </form>
                                            </div>
                                        @endcan
                                    </div>
                                    <div class="flex flex-wrap gap-x-4 gap-y-1 font-semibold text-kanivu-700">
                                        <a href="tel:{{ $entry->donor_phone }}" class="hover:underline">{{ $entry->donor_phone }}</a>
                                        @if ($entry->donor_email)
                                            <a href="mailto:{{ $entry->donor_email }}" class="hover:underline">{{ $entry->donor_email }}</a>
                                        @endif
                                    </div>
                                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-xl bg-slate-50 p-3 text-sm">
                                        <dt class="text-slate-500">Amount</dt>
                                        <dd class="font-bold">{{ $entry->formatted_amount }}</dd>
                                        <dt class="text-slate-500">Occasion</dt>
                                        <dd>{{ $entry->occasionLabel() }} @if ($entry->occasion_person_name) &middot; {{ $entry->occasion_person_name }} @endif</dd>
                                        <dt class="text-slate-500">Status</dt>
                                        <dd>{{ ucfirst($entry->status) }}</dd>
                                        <dt class="text-slate-500">Reminder</dt>
                                        <dd>{{ $entry->reminderScheduleLabel() }} @if ($entry->nextReminder) &middot; Next {{ $entry->nextReminder->due_date->format('j M Y') }} @endif</dd>
                                        @if ($entry->remarks)
                                            <dt class="text-slate-500">Remarks</dt>
                                            <dd class="whitespace-pre-line">{{ $entry->remarks }}</dd>
                                        @endif
                                    </dl>
                                </article>
                            @empty
                                <p class="px-5 py-8 text-center text-sm text-slate-600">No meal sponsorships booked for this date.</p>
                            @endforelse
                        </div>
                        <footer class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 px-5 py-4 text-sm font-bold">
                            <button type="button" @click="$refs.details.close()" class="cursor-pointer rounded-xl px-4 py-2.5 text-slate-600 hover:bg-slate-100">Close</button>
                            @can('manage-food')
                                <button type="button" aria-haspopup="dialog" aria-controls="book-meal"
                                        @click="$refs.details.close(); $dispatch('book-meal', { date: '{{ $date }}' })"
                                        class="cursor-pointer rounded-xl bg-kanivu-700 px-4 py-2.5 text-white hover:bg-kanivu-900">+ Add sponsorship</button>
                            @elsecan('manage-qr-food')
                                <a href="{{ route('qr.food', ['date' => $date]) }}" class="rounded-xl bg-kanivu-700 px-4 py-2.5 text-white hover:bg-kanivu-900">Open QR Food Portal</a>
                            @endcan
                        </footer>
                    </div>
                </dialog>
            </div>
        @endforeach
    </div>

    <div class="border-t border-slate-200 @min-[50rem]:hidden">
        <h3 class="bg-slate-50 px-4 py-2 text-sm font-extrabold text-slate-900">Donors in {{ $currentMonth->format('F') }}</h3>
        <div class="max-h-48 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($activeBookings as $entry)
                <button type="button" aria-haspopup="dialog" aria-controls="day-{{ $entry->sponsorship_date->toDateString() }}"
                        @click="document.getElementById($el.getAttribute('aria-controls')).showModal()"
                        class="flex w-full cursor-pointer items-center gap-3 px-3 py-2 text-left hover:bg-kanivu-50">
                    <time datetime="{{ $entry->sponsorship_date->toDateString() }}" class="w-10 shrink-0 text-center text-xs font-bold text-slate-500">
                        {{ $entry->sponsorship_date->format('D') }}
                        <span class="block text-lg font-extrabold text-slate-900">{{ $entry->sponsorship_date->day }}</span>
                    </time>
                    <span class="min-w-0 flex-1">
                        <span class="block text-base leading-snug font-bold wrap-anywhere text-slate-900">{{ $entry->donor_name }}</span>
                        <span class="mt-1 inline-block rounded border-l-[3px] px-2 py-0.5 text-xs font-bold {{ $mealStyles[$entry->meal_type] ?? $mealStyles['full_day'] }}">{{ $entry->mealTypeLabel() }}</span>
                    </span>
                    <svg class="size-4 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
                </button>
            @empty
                <p class="px-4 py-5 text-sm text-slate-600">No meal bookings this month.</p>
            @endforelse
        </div>
    </div>
</section>
