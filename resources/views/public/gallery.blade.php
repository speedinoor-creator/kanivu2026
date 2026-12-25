@extends('layouts.public')

@section('title', $page->title . ' • KANIVU Charitable Trust')
@section('meta_description', $page->meta_description)

@section('content')
<section class="bg-gradient-to-br from-[#393037] to-[#544239] text-white py-16">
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

@php
    $lightboxItems = $items->values()->map(fn ($item) => [
        'url' => $item->image_url,
        'title' => $item->title,
        'caption' => $item->caption,
        'category' => $item->categoryLabel(),
        'date' => $item->event_date?->format('d M Y'),
    ]);
@endphp

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-10"
         x-data="{
             open: false,
             current: 0,
             photos: @js($lightboxItems),
             show(index) {
                 this.current = index;
                 this.open = true;
             },
             close() {
                 this.open = false;
             },
             next() {
                 if (this.photos.length) this.current = (this.current + 1) % this.photos.length;
             },
             prev() {
                 if (this.photos.length) this.current = (this.current - 1 + this.photos.length) % this.photos.length;
             }
         }"
         @keydown.escape.window="close()"
         @keydown.arrow-right.window="if (open) next()"
         @keydown.arrow-left.window="if (open) prev()">

    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
        <p class="text-sm sm:text-base text-slate-600 max-w-2xl leading-relaxed">{{ $page->body }}</p>
        <div class="text-xs font-bold uppercase tracking-wider text-slate-400 shrink-0">
            Showing {{ $items->count() }} {{ Str::plural('Photo', $items->count()) }}
        </div>
    </div>

    <!-- Category Filter Bar -->
    <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-3 sm:mx-0 sm:flex-wrap sm:px-0 border-b border-slate-100" aria-label="Filter gallery photos">
        <a href="{{ route('public.gallery') }}"
           class="shrink-0 whitespace-nowrap px-4 py-2 rounded-[2px] text-xs font-bold uppercase tracking-wider transition {{ !$category ? 'bg-coral-500 text-white shadow-xs' : 'bg-[#F5F5F5] text-slate-700 hover:bg-peach-50 hover:text-coral-600' }}">
            All Photos
        </a>
        @foreach ($categories as $key => $label)
            <a href="{{ route('public.gallery', ['category' => $key]) }}"
               class="shrink-0 whitespace-nowrap px-4 py-2 rounded-[2px] text-xs font-bold uppercase tracking-wider transition {{ $category === $key ? 'bg-coral-500 text-white shadow-xs' : 'bg-[#F5F5F5] text-slate-700 hover:bg-peach-50 hover:text-coral-600' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Beautiful Responsive Mosaic Gallery Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
        @forelse ($items as $item)
            @php
                $isLeadCard = !$category && $loop->first && $items->count() >= 4;
            @endphp
            <article @click="show({{ $loop->index }})"
                     class="group cursor-pointer bg-white border border-slate-200 overflow-hidden shadow-2xs hover:shadow-md transition-all duration-300 flex flex-col {{ $isLeadCard ? 'md:col-span-2' : '' }}"
                     data-animate="fade-up"
                     data-delay="{{ ($loop->index % 3) * 100 }}">
                <div class="relative overflow-hidden bg-slate-100 {{ $isLeadCard ? 'h-72 sm:h-96' : 'h-64 sm:h-72' }}">
                    <img src="{{ $item->image_url }}"
                         alt="{{ $item->title }}"
                         class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500">

                    <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-black/10 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end justify-between p-5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white text-[#2B2B2B] text-[11px] font-bold uppercase tracking-wider rounded-[2px]">
                            <svg class="w-3.5 h-3.5 text-coral-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"/></svg>
                            View Full Photo
                        </span>
                    </div>

                    @if ($item->is_featured)
                        <span class="absolute top-3 left-3 px-2.5 py-1 bg-peach-50/95 text-coral-500 text-[10px] font-extrabold uppercase tracking-wider rounded-[2px]">
                            Featured
                        </span>
                    @endif
                </div>

                <div class="p-6 flex-1 flex flex-col justify-between bg-white">
                    <div>
                        <div class="flex items-center justify-between text-xs mb-2">
                            <span class="font-bold uppercase tracking-wider text-coral-500">{{ $item->categoryLabel() }}</span>
                            @if ($item->event_date)
                                <span class="text-slate-400 font-medium">{{ $item->event_date->format('d M Y') }}</span>
                            @endif
                        </div>
                        <h2 class="font-display text-2xl font-bold uppercase text-[#2B2B2B] group-hover:text-kanivu-700 transition-colors">
                            {{ $item->title }}
                        </h2>
                        @if ($item->caption)
                            <p class="text-xs sm:text-sm text-slate-600 mt-2 leading-relaxed">{{ $item->caption }}</p>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full bg-[#F5F5F5] p-12 text-center text-slate-500 text-sm">
                No gallery images found in this category yet.
            </div>
        @endforelse
    </div>

    <!-- Interactive Lightbox Modal -->
    <div x-show="open"
         x-transition.opacity.duration.200ms
         style="display: none;"
         class="fixed inset-0 z-50 bg-black/88 backdrop-blur-xs flex items-center justify-center p-4 sm:p-8"
         @click.self="close()">
        <div class="relative max-w-5xl w-full bg-white shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <button @click="close()" type="button" aria-label="Close Lightbox"
                    class="absolute top-3 right-3 z-20 w-9 h-9 rounded-full bg-white/95 hover:bg-coral-500 text-slate-800 hover:text-white flex items-center justify-center shadow-md transition">
                &times;
            </button>

            <div class="lg:col-span-8 bg-slate-950 relative flex items-center justify-center min-h-[280px] sm:min-h-[460px]">
                <template x-if="photos[current]">
                    <img :src="photos[current].url" :alt="photos[current].title" class="max-h-[75vh] w-full object-contain">
                </template>

                <button @click="prev()" type="button" aria-label="Previous Photo"
                        class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 hover:bg-white text-slate-900 flex items-center justify-center shadow-md transition">
                    &larr;
                </button>
                <button @click="next()" type="button" aria-label="Next Photo"
                        class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 hover:bg-white text-slate-900 flex items-center justify-center shadow-md transition">
                    &rarr;
                </button>
            </div>

            <div class="lg:col-span-4 p-6 sm:p-8 flex flex-col justify-between bg-white">
                <template x-if="photos[current]">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="px-2.5 py-1 bg-peach-50 text-coral-500 font-bold uppercase tracking-wider rounded-[2px]" x-text="photos[current].category"></span>
                            <span class="text-slate-400 font-medium" x-text="photos[current].date"></span>
                        </div>
                        <h3 class="font-display text-3xl font-bold uppercase text-[#2B2B2B] leading-tight" x-text="photos[current].title"></h3>
                        <p class="text-sm text-slate-600 leading-relaxed" x-text="photos[current].caption"></p>
                    </div>
                </template>

                <div class="pt-6 mt-6 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Photo <span class="font-bold text-slate-800" x-text="current + 1"></span> of <span x-text="photos.length"></span></span>
                    <button @click="close()" type="button" class="font-bold text-kanivu-700 hover:underline">Close</button>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
