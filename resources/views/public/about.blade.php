@extends('layouts.public')

@section('title', $page->title . ' • KANIVU Charitable Trust')
@section('meta_description', $page->meta_description)

@section('content')
<section class="bg-gradient-to-br from-[#302d35] to-[#4a3a4d] text-white py-16">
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

<section class="bg-peach-50 border-b border-peach-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-2">
        <span class="font-display text-lg uppercase tracking-wide text-coral-500">കനിവ് ചാരിറ്റബിൾ ട്രസ്റ്റ് കുന്നംകുളം • ENTE VEEDU KANIVU</span>
        @if (!empty($page->extra_data['reg_no']))
            <span class="text-xs font-bold text-kanivu-700">{{ $page->extra_data['reg_no'] }}</span>
        @endif
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-12">
    @if (!empty($page->extra_data['vision']) || !empty($page->extra_data['mission']))
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @if (!empty($page->extra_data['vision']))
                <div class="bg-[#F5F5F5] p-8 border-t-4 border-coral-500" data-animate="fade-up">
                    <h2 class="font-display text-2xl font-bold uppercase text-[#2B2B2B] mb-3">Our Vision</h2>
                    <p class="text-sm text-slate-700 leading-relaxed">{{ $page->extra_data['vision'] }}</p>
                </div>
            @endif
            @if (!empty($page->extra_data['mission']))
                <div class="bg-[#F5F5F5] p-8 border-t-4 border-lavender-500" data-animate="fade-up" data-delay="100">
                    <h2 class="font-display text-2xl font-bold uppercase text-[#2B2B2B] mb-3">Our Mission</h2>
                    <p class="text-sm text-slate-700 leading-relaxed">{{ $page->extra_data['mission'] }}</p>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-5 space-y-5" data-animate="fade-left">
            <img src="{{ asset('images/theme/impact-care.jpg') }}" alt="Care at Ente Veedu Kanivu" class="w-full h-72 object-cover">
            <div class="bg-white border border-slate-200 p-5 text-center">
                <img src="{{ asset('images/kanivu-logo.svg') }}" alt="Kanivu Trust Logo" class="h-20 mx-auto">
            </div>
        </div>
        <div class="lg:col-span-7 space-y-6" data-animate="fade-right" data-delay="100">
            <h2 class="font-display text-3xl sm:text-4xl font-bold uppercase text-[#2B2B2B]">Our Story &amp; Governance</h2>
            <div class="text-sm sm:text-base text-slate-600 leading-relaxed whitespace-pre-line">
                {{ $page->body }}
            </div>
            <div class="pt-2">
                <a href="{{ $page->cta_url ?: route('public.services') }}"
                   class="inline-block px-7 py-3 bg-lavender-100 hover:bg-kanivu-700 text-kanivu-700 hover:text-white text-xs font-bold uppercase tracking-wider rounded-[2px] transition">
                    {{ $page->cta_label ?: 'Explore Our Services' }}
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
