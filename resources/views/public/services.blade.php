@extends('layouts.public')

@section('title', $page->title . ' • KANIVU Charitable Trust')
@section('meta_description', $page->meta_description)

@section('content')
<section class="bg-gradient-to-br from-[#303b37] to-[#4b4235] text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if ($page->hero_badge)
            <span class="inline-block px-3 py-1 bg-coral-500 text-white text-[11px] font-bold uppercase tracking-widest rounded-[2px] mb-4">
                {{ $page->hero_badge }}
            </span>
        @endif
        <h1 class="font-display text-[clamp(1.9rem,8vw,3.75rem)] font-bold uppercase tracking-tight leading-tight [overflow-wrap:anywhere]">{{ $page->title }}</h1>
        <p class="text-white/80 mt-3 max-w-2xl text-sm sm:text-base">{{ $page->subtitle }}</p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 bg-[#F5F5F5] p-8 sm:p-10" data-animate="fade-up">
            <h2 class="font-display text-3xl font-bold uppercase text-[#2B2B2B] mb-4">Daily Care &amp; Seva Programs</h2>
            <div class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line">
                {{ $page->body }}
            </div>
        </div>
        <div class="lg:col-span-5 space-y-4" data-animate="fade-up" data-delay="100">
            <img src="{{ asset('images/theme/food-seva.jpg') }}" alt="Food Seva" class="w-full h-56 object-cover">
            <img src="{{ asset('images/theme/medical-care.jpg') }}" alt="Medical Care" class="w-full h-56 object-cover">
        </div>
    </div>

    @if (!empty($page->extra_data['meal_tariffs']))
        <div class="bg-peach-50 p-8 sm:p-10">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
                <div>
                    <h2 class="font-display text-3xl sm:text-4xl font-bold uppercase text-coral-500">Daily Annadanam Sponsorship Guidelines</h2>
                    <p class="text-sm text-slate-600 mt-1">Sponsor a meal in honor of loved ones — birthdays, anniversaries, or memorials.</p>
                </div>
                <a href="{{ route('public.contact') }}" class="px-6 py-3 bg-coral-500 hover:bg-coral-600 text-white text-xs font-extrabold uppercase tracking-wider rounded-[2px] transition self-start">
                    Book Meal Slot &rarr;
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($page->extra_data['meal_tariffs'] as $tariff)
                    <div class="bg-white p-6 shadow-2xs" data-animate="fade-up" data-delay="{{ $loop->index * 100 }}">
                        <div class="text-xs font-bold uppercase text-slate-500">{{ $tariff['meal'] ?? '' }}</div>
                        <div class="w-6 h-0.5 bg-coral-500 my-2"></div>
                        <div class="font-display text-3xl font-bold text-kanivu-700 mt-2">{{ $tariff['amount'] ?? '' }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
@endsection
