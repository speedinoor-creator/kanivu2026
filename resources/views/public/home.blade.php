@extends('layouts.public')

@section('title', $page->title . ' • ' . $home['hero']['title_suffix'])
@section('meta_description', $page->meta_description ?? '')

@section('content')
<!-- 1. FULL-SCREEN HERO SECTION (Extra tall background so callout overlaps cleanly below first 100vh) -->
<section class="relative min-h-[110vh] sm:min-h-[120vh] flex items-center overflow-hidden bg-[#1D1B1A]"
         style="background-image: url('{{ asset($home['hero']['background_image']) }}'); background-size: cover; background-position: 68% 20%;">

    <!-- Directional Dark Gradient Overlay (Left darker for crisp white text, fading right so caregiver & elder stay bright) -->
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-black/85 via-black/50 to-black/15"></div>
    <div class="pointer-events-none absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-black/45 via-black/15 to-transparent"></div>

    <!-- Hero Content Directly Over Image on Left (Centered in first 100vh) -->
    <div class="relative z-10 w-full px-4 sm:px-8 lg:px-12 xl:px-14 pt-32 sm:pt-36 pb-40 sm:pb-52">
        <div class="max-w-[550px] space-y-5">
            <p class="hero-anim-label text-[11px] sm:text-xs font-bold uppercase tracking-[0.22em] text-peach-100">
                {{ $home['hero']['eyebrow'] }}
            </p>

            <h1 class="hero-anim-title font-display text-[clamp(2rem,8vw,4.5rem)] font-bold uppercase tracking-tight text-white leading-[1.03] [overflow-wrap:anywhere] [text-shadow:0_2px_16px_rgba(0,0,0,0.35)]">
                {{ $home['hero']['heading_line_1'] }}<br>
                {{ $home['hero']['heading_line_2'] }}
            </h1>

            <p class="hero-anim-desc text-base sm:text-[19px] text-white leading-relaxed max-w-[550px] [text-shadow:0_1px_10px_rgba(0,0,0,0.35)]">
                {{ $home['hero']['description'] }}
            </p>

            <div class="hero-anim-cta pt-2">
                <a href="{{ $home['hero']['button_url'] }}"
                   class="inline-flex items-center gap-2 px-8 py-4 rounded-[4px] bg-[#FF5700] hover:bg-[#E04D00] text-white text-xs sm:text-sm font-bold uppercase tracking-wider shadow-lg transition">
                    {{ $home['hero']['button'] }} &rarr;
                </a>
            </div>
        </div>
    </div>
</section>

<!-- 1B. OVERLAPPING CHARITY CALLOUT CARD (NRC-Inspired) -->
<section class="bg-white pb-12">
    <div class="w-full lg:w-[88%] mr-auto">
        <div class="relative z-30 -mt-14 sm:-mt-24 bg-[#F5F5F5] px-6 sm:px-12 lg:px-16 py-9 sm:py-12" data-animate="fade-up">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-12 items-start">
                <div class="lg:col-span-6 space-y-2">
                    <p class="text-xs sm:text-sm font-medium text-slate-600">{{ $home['giving']['eyebrow'] }}</p>
                    <h2 class="text-2xl sm:text-4xl font-extrabold text-[#1F1F1F] tracking-tight leading-tight">
                        {{ $home['giving']['heading'] }}
                    </h2>
                </div>

                <div class="lg:col-span-6 space-y-5">
                    <p class="text-sm sm:text-[15px] text-slate-600 leading-relaxed">
                        {{ $home['giving']['description'] }}
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ $home['giving']['gift_url'] }}"
                           class="px-6 py-3 rounded-[4px] bg-[#FF5700] hover:bg-[#E04D00] text-white text-xs sm:text-sm font-bold shadow-2xs transition">
                            {{ $home['giving']['gift_button'] }}
                        </a>
                        <a href="{{ $home['giving']['more_url'] }}"
                           class="px-6 py-3 rounded-[4px] bg-[#FF5700] hover:bg-[#E04D00] text-white text-xs sm:text-sm font-bold shadow-2xs transition">
                            {{ $home['giving']['more_button'] }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Clean Horizontal-Ruled "Latest news" Divider matching Screenshot 2 -->
    @if ($announcements->isNotEmpty())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14">
            <div class="flex items-center gap-6 mb-8" data-animate="fade-up">
                <div class="flex-1 border-t border-slate-200"></div>
                <h2 class="text-base sm:text-lg font-normal text-slate-600">{{ $home['giving']['news_heading'] }}</h2>
                <div class="flex-1 border-t border-slate-200"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach ($announcements->take(3) as $announcement)
                    <div class="bg-white border border-slate-200/80 p-6 hover:shadow-sm transition" data-animate="fade-up" data-delay="{{ $loop->index * 100 }}">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#FF5700]">{{ $announcement->published_at->format('d M Y') }}</span>
                        <h3 class="font-bold text-base text-[#1F1F1F] mt-2 leading-snug">{{ $announcement->title }}</h3>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">{{ $announcement->summary }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>

<!-- 2. FULL-WIDTH PEACH CTA STRIP -->
<section class="bg-peach-50 border-b border-peach-100">
    <a href="{{ $home['giving']['banner_url'] }}" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between gap-4 group">
        <span class="font-display text-lg sm:text-2xl font-bold uppercase tracking-wide text-coral-500 group-hover:text-coral-600 transition">
            {{ $home['giving']['banner_text'] }} &rarr;
        </span>
    </a>
</section>

<!-- 3. 50/50 SPLIT IMPACT SHOWCASE -->
<section class="grid grid-cols-1 lg:grid-cols-2 bg-white overflow-hidden">
    <div class="min-h-[420px] lg:min-h-[600px] bg-slate-100 overflow-hidden" data-animate="fade-left">
        <img src="{{ asset($home['impact']['care_image']) }}"
             alt="{{ $home['impact']['care_alt'] }}"
             class="w-full h-full object-cover object-top">
    </div>
    <div class="flex items-center px-6 sm:px-12 lg:px-16 py-14 lg:py-20" data-animate="fade-right" data-delay="100">
        <div class="max-w-lg space-y-5">
            <h2 class="font-display text-4xl sm:text-5xl font-bold uppercase text-[#2B2B2B] leading-[1.02]">
                {{ $home['impact']['heading_line_1'] }}<br>
                {{ $home['impact']['heading_line_2'] }}
            </h2>
            <p class="text-sm font-semibold text-[#2B2B2B]">
                {{ $home['impact']['intro'] }}
            </p>
            <div class="text-sm text-slate-600 leading-relaxed whitespace-pre-line">
                {{ $page->body }}
            </div>
            <div class="pt-3 flex flex-wrap items-baseline gap-6">
                <div>
                    <span class="font-display text-4xl sm:text-5xl font-bold text-lavender-500 tracking-tight" data-count-to="{{ $home['impact']['meals_number'] }}" data-count-suffix="{{ $home['impact']['suffix'] }}">{{ number_format((int) $home['impact']['meals_number']) }}{{ $home['impact']['suffix'] }}</span>
                    <span class="font-display text-sm uppercase tracking-wider text-slate-400 ml-1">{{ $home['impact']['statistic_label'] }}</span>
                </div>
                <div class="bg-white border border-kanivu-100 rounded-xl px-3 py-2 shadow-2xs">
                    <img src="{{ asset($home['impact']['logo_image']) }}" alt="{{ $home['impact']['logo_alt'] }}" class="h-12 w-auto">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 4. MONOCHROME TRUST PILLARS + 3-COLUMN BENTO -->
<section class="bg-white border-t border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 grid grid-cols-2 sm:grid-cols-5 gap-6 items-center text-center">
        <div class="font-display text-lg uppercase tracking-widest text-slate-300 font-bold">{{ $home['services']['highlight_1'] }}</div>
        <div class="font-display text-lg uppercase tracking-widest text-slate-300 font-bold">{{ $home['services']['highlight_2'] }}</div>
        <div class="font-display text-lg uppercase tracking-widest text-slate-300 font-bold">{{ $home['services']['highlight_3'] }}</div>
        <div class="font-display text-lg uppercase tracking-widest text-slate-300 font-bold">{{ $home['services']['highlight_4'] }}</div>
        <div class="col-span-2 sm:col-span-1 font-display text-lg uppercase tracking-widest text-slate-300 font-bold">{{ $home['services']['highlight_5'] }}</div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3">
        <div class="min-h-[380px] lg:min-h-[500px] overflow-hidden" data-animate="zoom-in">
            <img src="{{ asset($home['services']['left_image']) }}" alt="{{ $home['services']['left_alt'] }}" class="w-full h-full object-cover object-top">
        </div>

        <div class="bg-peach-50 px-8 sm:px-12 py-14 flex flex-col justify-center" data-animate="fade-up" data-delay="100">
            <h2 class="font-display text-4xl font-bold uppercase text-coral-500 mb-6">{{ $home['services']['heading'] }}</h2>
            <ul class="space-y-3 text-sm text-slate-700">
                <li class="flex items-start gap-2.5">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-coral-500 shrink-0"></span>
                    <span>{{ $home['services']['service_1'] }}</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-coral-500 shrink-0"></span>
                    <span>{{ $home['services']['service_2'] }}</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-coral-500 shrink-0"></span>
                    <span>{{ $home['services']['service_3'] }}</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <span class="mt-1.5 h-2 w-2 rounded-full bg-coral-500 shrink-0"></span>
                    <span>{{ $home['services']['service_4'] }}</span>
                </li>
            </ul>
            <a href="{{ $home['services']['button_url'] }}" class="mt-7 inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-coral-500 hover:text-coral-600 underline underline-offset-4">
                {{ $home['services']['button'] }} &rarr;
            </a>
        </div>

        <div class="min-h-[380px] lg:min-h-[500px] overflow-hidden" data-animate="zoom-in" data-delay="200">
            <img src="{{ asset($home['services']['right_image']) }}" alt="{{ $home['services']['right_alt'] }}" class="w-full h-full object-cover object-top">
        </div>
    </div>
</section>

<!-- 5. LIFE AT ENTE VEEDU — 3-PHOTO EDITORIAL STORY STRIP -->
<section class="bg-white py-16 sm:py-20 border-t border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-10">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-coral-500">{{ $home['stories']['eyebrow'] }}</span>
                <h2 class="font-display text-4xl sm:text-5xl font-bold uppercase text-[#2B2B2B] mt-1">{{ $home['stories']['heading'] }}</h2>
            </div>
            <a href="{{ $home['stories']['button_url'] }}" class="text-xs font-extrabold uppercase tracking-wider text-kanivu-700 hover:underline">
                {{ $home['stories']['button'] }} &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
            <article class="group bg-[#F5F5F5] overflow-hidden" data-animate="fade-up">
                <div class="h-72 overflow-hidden">
                    <img src="{{ asset($home['story_1']['story_image']) }}"
                         alt="{{ $home['story_1']['story_alt'] }}"
                         class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                </div>
                <div class="p-6">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-coral-500">{{ $home['story_1']['tag'] }}</span>
                    <h3 class="font-display text-2xl font-bold uppercase text-[#2B2B2B] mt-1">{{ $home['story_1']['heading'] }}</h3>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                        {{ $home['story_1']['description'] }}
                    </p>
                </div>
            </article>

            <article class="group bg-[#F5F5F5] overflow-hidden" data-animate="fade-up" data-delay="100">
                <div class="h-72 overflow-hidden">
                    <img src="{{ asset($home['story_2']['story_image']) }}"
                         alt="{{ $home['story_2']['story_alt'] }}"
                         class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                </div>
                <div class="p-6">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-coral-500">{{ $home['story_2']['tag'] }}</span>
                    <h3 class="font-display text-2xl font-bold uppercase text-[#2B2B2B] mt-1">{{ $home['story_2']['heading'] }}</h3>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                        {{ $home['story_2']['description'] }}
                    </p>
                </div>
            </article>

            <article class="group bg-[#F5F5F5] overflow-hidden" data-animate="fade-up" data-delay="200">
                <div class="h-72 overflow-hidden">
                    <img src="{{ asset($home['story_3']['story_image']) }}"
                         alt="{{ $home['story_3']['story_alt'] }}"
                         class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">
                </div>
                <div class="p-6">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-coral-500">{{ $home['story_3']['tag'] }}</span>
                    <h3 class="font-display text-2xl font-bold uppercase text-[#2B2B2B] mt-1">{{ $home['story_3']['heading'] }}</h3>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                        {{ $home['story_3']['description'] }}
                    </p>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- 5B. WHITE-THEME PHOTO CAROUSEL SLIDESHOW -->
@php
    $carouselSlides = collect($home)->filter(fn ($fields, $key) => str_starts_with($key, 'slide_'))->values();
@endphp

<section class="bg-white py-16 sm:py-20 border-t border-slate-100"
         x-data="{
             active: 0,
             paused: false,
             total: {{ count($carouselSlides) }},
             timer: null,
             start() {
                 this.stop();
                 this.paused = false;
                 this.timer = setInterval(() => { this.active = (this.active + 1) % this.total; }, 2200);
             },
             stop() {
                 this.paused = true;
                 if (this.timer) { clearInterval(this.timer); this.timer = null; }
             },
             next() { this.active = (this.active + 1) % this.total; this.start(); },
             prev() { this.active = (this.active - 1 + this.total) % this.total; this.start(); },
             go(i) { this.active = i; this.start(); }
         }"
         x-init="start()"
         @mouseenter="stop()"
         @mouseleave="start()"
         :class="paused ? 'is-paused' : ''">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8" data-animate="fade-up">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-kanivu-600">{{ $home['slideshow']['eyebrow'] }}</span>
                <h2 class="font-display text-4xl sm:text-5xl font-bold uppercase text-[#2B2B2B] mt-1">{{ $home['slideshow']['heading'] }}</h2>
            </div>
            <div class="flex items-center gap-2">
                <button @click="prev()" type="button" aria-label="Previous slide"
                        class="w-10 h-10 rounded-full bg-white border border-slate-200 hover:border-kanivu-600 text-slate-700 hover:text-kanivu-700 flex items-center justify-center shadow-2xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <span class="text-xs font-mono font-bold text-slate-500 px-2">
                    <span x-text="String(active + 1).padStart(2, '0')">01</span> / {{ str_pad((string) count($carouselSlides), 2, '0', STR_PAD_LEFT) }}
                </span>
                <button @click="next()" type="button" aria-label="Next slide"
                        class="w-10 h-10 rounded-full bg-white border border-slate-200 hover:border-kanivu-600 text-slate-700 hover:text-kanivu-700 flex items-center justify-center shadow-2xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </div>

        <div class="bg-white border border-slate-200 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12" data-animate="fade-up" data-delay="100">
            <!-- Horizontal Sliding Image Track -->
            <div class="lg:col-span-8 relative h-[300px] sm:h-[430px] lg:h-[500px] bg-slate-50 overflow-hidden">
                <div class="flex h-full transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-transform"
                     :style="'transform: translateX(-' + (active * 100) + '%)'">
                    @foreach ($carouselSlides as $index => $slide)
                        <div class="w-full h-full shrink-0 overflow-hidden relative">
                            <img src="{{ asset($slide['photo_image']) }}"
                                 alt="{{ $slide['title'] }}"
                                 class="w-full h-full object-cover object-top transition-transform duration-[2200ms] ease-out"
                                 :class="active === {{ $index }} ? 'scale-105' : 'scale-100'">
                        </div>
                    @endforeach
                </div>

                <!-- Animated Slide Timer Progress Bar -->
                <div class="absolute inset-x-0 bottom-0 h-[3px] bg-white/40 z-10 overflow-hidden">
                    <template x-for="i in [active]" :key="i">
                        <div class="h-full w-full bg-coral-500 animate-slide-bar"></div>
                    </template>
                </div>

                <!-- Crisp White Overlay Arrows on Stage -->
                <button @click="prev()" type="button" aria-label="Previous Slide"
                        class="sm:hidden absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 text-slate-800 flex items-center justify-center shadow-md">
                    &larr;
                </button>
                <button @click="next()" type="button" aria-label="Next Slide"
                        class="sm:hidden absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 text-slate-800 flex items-center justify-center shadow-md">
                    &rarr;
                </button>
            </div>

            <!-- White Theme Caption & Thumbnails Panel -->
            <div class="lg:col-span-4 bg-white p-7 sm:p-10 flex flex-col justify-between border-t lg:border-t-0 lg:border-l border-slate-100">
                <div class="relative min-h-[225px] overflow-hidden">
                    @foreach ($carouselSlides as $index => $slide)
                        <div x-show="active === {{ $index }}"
                             x-transition:enter="transition ease-out duration-300"
                             x-transition:enter-start="opacity-0 translate-y-3"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 translate-y-0"
                             x-transition:leave-end="opacity-0 -translate-y-2"
                             class="absolute inset-0 space-y-4">
                            <span class="inline-block px-3 py-1 bg-peach-50 text-coral-500 text-[11px] font-bold uppercase tracking-widest rounded-[2px]">
                                {{ $slide['tag'] }}
                            </span>
                            <h3 class="font-display text-3xl sm:text-4xl font-bold uppercase text-[#2B2B2B] leading-[1.02]">
                                {{ $slide['title'] }}
                            </h3>
                            <p class="text-sm text-slate-600 leading-relaxed">
                                {{ $slide['description'] }}
                            </p>
                            <div class="pt-2">
                                <a href="{{ $slide['cta_url'] }}"
                                   class="inline-block px-6 py-2.5 bg-lavender-100 hover:bg-kanivu-700 text-kanivu-700 hover:text-white text-xs font-bold uppercase tracking-wider rounded-[2px] transition">
                                    {{ $slide['cta_label'] }} &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- White Thumbnail Selector + Progress Dots -->
                <div class="pt-6 mt-6 border-t border-slate-100 space-y-4">
                    <div class="grid grid-cols-6 gap-1.5">
                        @foreach ($carouselSlides as $index => $slide)
                            <button @click="go({{ $index }})" type="button" aria-label="Go to slide {{ $index + 1 }}"
                                    class="h-11 overflow-hidden border-2 transition"
                                    :class="active === {{ $index }} ? 'border-coral-500 opacity-100' : 'border-transparent opacity-55 hover:opacity-90'">
                                <img src="{{ asset($slide['photo_image']) }}" alt="" class="w-full h-full object-cover object-top">
                            </button>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-1.5">
                        @foreach ($carouselSlides as $index => $slide)
                            <button @click="go({{ $index }})" type="button" aria-label="Slide {{ $index + 1 }}"
                                    class="h-1.5 rounded-full transition-all duration-300"
                                    :class="active === {{ $index }} ? 'w-7 bg-coral-500' : 'w-2 bg-slate-200 hover:bg-slate-300'"></button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. 4-COLUMN TRANSPARENCY, REPORTS & ANNOUNCEMENTS GRID -->
<section class="bg-[#F5F5F5] py-16 sm:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <h2 class="font-display text-4xl sm:text-5xl font-bold uppercase text-[#2B2B2B]">{{ $home['updates']['heading'] }}</h2>
            <p class="text-sm text-slate-600 mt-3 leading-relaxed">
                {{ $home['updates']['description'] }}
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white p-7 shadow-2xs" data-animate="fade-up">
                <h3 class="font-display text-2xl font-bold uppercase text-[#2B2B2B]">{{ $home['column_1']['heading'] }}</h3>
                <div class="w-8 h-0.5 bg-coral-500 mt-2 mb-5"></div>
                <ul class="space-y-2 text-xs text-slate-600">
                    <li>{{ $home['column_1']['line_1'] }}</li>
                    <li>{{ $home['column_1']['line_2'] }}</li>
                    <li>{{ $home['column_1']['line_3'] }}</li>
                    <li>{{ $home['column_1']['line_4'] }}</li>
                    <li><a href="{{ $home['column_1']['button_url'] }}" class="text-kanivu-700 font-bold hover:underline">{{ $home['column_1']['button'] }} &rarr;</a></li>
                </ul>
            </div>

            <div class="bg-white p-7 shadow-2xs" data-animate="fade-up" data-delay="100">
                <h3 class="font-display text-2xl font-bold uppercase text-[#2B2B2B]">{{ $home['column_2']['heading'] }}</h3>
                <div class="w-8 h-0.5 bg-coral-500 mt-2 mb-5"></div>
                <ul class="space-y-2 text-xs text-slate-600">
                    <li>{{ $home['column_2']['line_1'] }}</li>
                    <li>{{ $home['column_2']['line_2'] }}</li>
                    <li>{{ $home['column_2']['line_3'] }}</li>
                    <li>{{ $home['column_2']['line_4'] }}</li>
                    <li><a href="{{ $home['column_2']['button_url'] }}" class="text-kanivu-700 font-bold hover:underline">{{ $home['column_2']['button'] }} &rarr;</a></li>
                </ul>
            </div>

            <div class="bg-white p-7 shadow-2xs" data-animate="fade-up" data-delay="200">
                <h3 class="font-display text-2xl font-bold uppercase text-[#2B2B2B]">{{ $home['column_3']['heading'] }}</h3>
                <div class="w-8 h-0.5 bg-coral-500 mt-2 mb-5"></div>
                <ul class="space-y-2 text-xs text-slate-600">
                    <li>{{ $home['column_3']['line_1'] }}</li>
                    <li>{{ $home['column_3']['line_2'] }}</li>
                    <li>{{ $home['column_3']['line_3'] }}</li>
                    <li>{{ $home['column_3']['line_4'] }}</li>
                    <li><a href="{{ $home['column_3']['button_url'] }}" class="text-kanivu-700 font-bold hover:underline">{{ $home['column_3']['button'] }} &rarr;</a></li>
                </ul>
            </div>

            <div class="bg-white p-7 shadow-2xs" data-animate="fade-up" data-delay="300">
                <h3 class="font-display text-2xl font-bold uppercase text-[#2B2B2B]">{{ $home['updates']['notices_heading'] }}</h3>
                <div class="w-8 h-0.5 bg-coral-500 mt-2 mb-5"></div>
                <ul class="space-y-2.5 text-xs text-slate-600">
                    @forelse ($announcements->take(3) as $announcement)
                        <li class="leading-snug">
                            <span class="font-bold text-[#2B2B2B]">{{ $announcement->title }}</span>
                            <span class="block text-[11px] text-slate-400">{{ $announcement->published_at->format('d M Y') }}</span>
                        </li>
                    @empty
                        <li>{{ $home['updates']['empty_message'] }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- 7. WAYS YOU CAN SUPPORT KANIVU -->
<section class="bg-white py-16 border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5 space-y-4" data-animate="fade-left">
                <span class="text-xs font-bold uppercase tracking-widest text-lavender-500">{{ $home['support']['eyebrow'] }}</span>
                <h2 class="font-display text-4xl sm:text-5xl font-bold uppercase text-[#2B2B2B] leading-[1.02]">
                    {{ $home['support']['heading_line_1'] }}<br>
                    {{ $home['support']['heading_line_2'] }}
                </h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    {{ $home['support']['description'] }}
                </p>
                <a href="{{ $home['support']['button_url'] }}" class="inline-block px-7 py-3 bg-coral-500 hover:bg-coral-600 text-white text-xs font-bold uppercase tracking-wider rounded-[2px] transition">
                    {{ $home['support']['button'] }}
                </a>
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-peach-50 p-6" data-animate="fade-up">
                    <div class="font-display text-xl font-bold uppercase text-coral-500">{{ $home['support']['option_1'] }}</div>
                    <p class="text-xs text-slate-700 mt-2 leading-relaxed">
                        {{ $home['support']['description_1'] }}
                    </p>
                </div>
                <div class="bg-lavender-100 p-6" data-animate="fade-up" data-delay="100">
                    <div class="font-display text-xl font-bold uppercase text-kanivu-700">{{ $home['support']['option_2'] }}</div>
                    <p class="text-xs text-slate-700 mt-2 leading-relaxed">
                        {{ $home['support']['description_2'] }}
                    </p>
                </div>
                <div class="bg-[#F5F5F5] p-6" data-animate="fade-up" data-delay="200">
                    <div class="font-display text-xl font-bold uppercase text-[#2B2B2B]">{{ $home['support']['option_3'] }}</div>
                    <p class="text-xs text-slate-700 mt-2 leading-relaxed">
                        {{ $home['support']['description_3'] }}
                    </p>
                </div>
                <div class="bg-[#F5F5F5] p-6" data-animate="fade-up" data-delay="300">
                    <div class="font-display text-xl font-bold uppercase text-[#2B2B2B]">{{ $home['support']['option_4'] }}</div>
                    <p class="text-xs text-slate-700 mt-2 leading-relaxed">
                        {{ $home['support']['description_4'] }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 8. 50/50 FEATURED SPONSORSHIP SPOTLIGHT -->
<section class="grid grid-cols-1 lg:grid-cols-2 bg-white overflow-hidden">
    <div class="min-h-[420px] lg:min-h-[580px] overflow-hidden bg-slate-100" data-animate="fade-left">
        @php
            $spotlightPhoto = $featuredGallery->first(fn ($g) => ! str_ends_with($g->image_path, '.svg'));
        @endphp
        @if ($home['spotlight']['spotlight_image'])
            <img src="{{ asset($home['spotlight']['spotlight_image']) }}" alt="{{ $home['spotlight']['spotlight_alt'] }}" class="w-full h-full object-cover object-top">
        @elseif ($spotlightPhoto)
            <img src="{{ $spotlightPhoto->image_url }}"
                 alt="{{ $spotlightPhoto->title }}"
                 class="w-full h-full object-cover object-top">
        @else
            <img src="{{ asset('images/theme/food-seva.jpg') }}" alt="Annadanam at Kunnamkulam" class="w-full h-full object-cover object-top">
        @endif
    </div>

    <div class="flex items-center px-6 sm:px-12 lg:px-16 py-14 lg:py-20" data-animate="fade-right" data-delay="100">
        <div class="max-w-lg space-y-5">
            <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-400">
                <svg class="w-4 h-4 text-lavender-500" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z"/></svg>
                <span>{{ $home['spotlight']['location'] }}</span>
            </div>

            <h2 class="font-display text-4xl sm:text-5xl font-bold uppercase text-[#2B2B2B] leading-[1.02]">
                {{ $home['spotlight']['heading_line_1'] }}<br>
                {{ $home['spotlight']['heading_line_2'] }}
            </h2>
            <p class="text-sm text-slate-600">{{ $home['spotlight']['description'] }}</p>

            <div class="flex flex-wrap gap-6 font-display text-xl uppercase tracking-wide text-lavender-500">
                <span>{{ $home['spotlight']['bookings_label'] }} {{ $todaysSponsorships->count() }}</span>
                <span>{{ $home['spotlight']['goal'] }}</span>
            </div>

            @if ($todaysSponsorships->isNotEmpty())
                <div class="space-y-2 pt-1">
                    @foreach ($todaysSponsorships as $sponsor)
                        <div class="text-xs bg-kanivu-50 border border-kanivu-100 px-3.5 py-2 flex items-center justify-between">
                            <span class="font-bold text-kanivu-900">{{ $sponsor->donor_name }}</span>
                            <span class="font-semibold text-kanivu-700">{{ $sponsor->mealTypeLabel() }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-slate-600 leading-relaxed">
                    {{ $home['spotlight']['empty_message'] }}
                </p>
            @endif

            <div class="pt-2 flex flex-wrap gap-3">
                <a href="{{ $home['spotlight']['donate_url'] }}"
                   class="inline-block px-7 py-3 bg-lavender-100 hover:bg-kanivu-700 text-kanivu-700 hover:text-white text-xs font-bold rounded-[2px] transition">
                    {{ $home['spotlight']['donate_button'] }}
                </a>
                <a href="{{ $home['spotlight']['gallery_url'] }}"
                   class="inline-block px-7 py-3 border border-slate-200 hover:border-kanivu-400 text-slate-700 text-xs font-bold rounded-[2px] transition">
                    {{ $home['spotlight']['gallery_button'] }}
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
