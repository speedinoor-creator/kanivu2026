<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'KANIVU Charitable Trust Kunnamkulam • എന്റെ വീട് കനിവ്')</title>
    <meta name="description" content="@yield('meta_description', 'Kanivu Charitable Trust (Ente Veedu Kanivu), Kunnamkulam — compassionate shelter, daily Annadanam, and medical care.')">
    <link rel="icon" href="{{ asset($home['header']['site_icon_image']) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Malayalam:wght@400;600;700&family=Oswald:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-[#2B2B2B] antialiased flex flex-col">
    @php
        $isHome = request()->routeIs('public.home');
        $navLinks = [
            ['route' => 'public.home', 'label' => $home['header']['home_label']],
            ['route' => 'public.about', 'label' => $home['header']['about_label']],
            ['route' => 'public.services', 'label' => $home['header']['services_label']],
            ['route' => 'public.gallery', 'label' => $home['header']['gallery_label']],
            ['route' => 'public.contact', 'label' => $home['header']['contact_label']],
        ];
    @endphp

    <header x-data="{
                open: false,
                portalsOpen: false,
                scrolled: {{ $isHome ? 'false' : 'true' }},
                hidden: false,
                lastY: 0,
                onScroll() {
                    const y = Math.max(window.scrollY, 0);
                    @if ($isHome)
                        this.scrolled = y > 40;
                    @endif
                    if (this.open || this.portalsOpen || y <= 80) {
                        this.hidden = false;
                    } else if (y > this.lastY + 6) {
                        this.hidden = true;
                    } else if (y < this.lastY - 6) {
                        this.hidden = false;
                    }
                    this.lastY = y;
                }
            }"
            @scroll.window="onScroll()"
            :class="[
                scrolled
                    ? 'bg-white/98 backdrop-blur-md text-[#1F1F1F] border-b border-slate-200/80 shadow-sm'
                    : 'bg-black/25 backdrop-blur-[4px] text-white border-b border-white/25',
                hidden ? '-translate-y-full opacity-0 pointer-events-none' : 'translate-y-0 opacity-100'
            ]"
            class="{{ $isHome ? 'fixed inset-x-0 top-0 z-50' : 'sticky top-0 z-50' }} transition-all duration-300 ease-out will-change-transform">
        <!-- Single-Row Main Navigation -->
        <div class="w-full px-4 sm:px-8 lg:px-12 xl:px-14">
            <div class="flex items-center justify-between gap-6 h-24 sm:h-28 lg:h-[116px]">
                <!-- Far Left: Original Kanivu Logo (No background box; light variant over hero, original purple on white) -->
                <a href="{{ route('public.home') }}" class="flex items-center shrink-0 group -ml-1">
                    <img x-show="!scrolled"
                         src="{{ asset($home['header']['light_logo_image']) }}"
                         alt="{{ $home['header']['light_logo_alt'] }}"
                         class="h-20 sm:h-24 lg:h-[92px] w-auto [filter:drop-shadow(0_1px_6px_rgba(0,0,0,0.45))] transition-opacity duration-200 group-hover:opacity-95"
                         @if (!$isHome) style="display: none;" @endif>
                    <img x-show="scrolled"
                         src="{{ asset($home['header']['dark_logo_image']) }}"
                         alt="{{ $home['header']['dark_logo_alt'] }}"
                         class="h-20 sm:h-24 lg:h-[92px] w-auto transition-opacity duration-200 group-hover:opacity-90"
                         @if ($isHome) style="display: none;" @endif>
                </a>

                <!-- Center: Clean Horizontal Navigation -->
                <nav aria-label="Primary Navigation" class="hidden lg:flex items-center justify-center gap-7 xl:gap-10">
                    @foreach ($navLinks as $link)
                        @php $active = request()->routeIs($link['route']); @endphp
                        <a href="{{ route($link['route']) }}"
                           class="relative py-1.5 text-[15px] lg:text-base font-medium tracking-wide transition-colors duration-200 whitespace-nowrap after:content-[''] after:absolute after:left-0 after:bottom-0 after:h-[2px] after:bg-[#FF5700] after:transition-all after:duration-200 {{ $active ? 'after:w-full font-semibold' : 'after:w-0 hover:after:w-full' }}"
                           :class="scrolled
                               ? '{{ $active ? 'text-[#1F1F1F]' : 'text-slate-600 hover:text-[#1F1F1F]' }}'
                               : '{{ $active ? 'text-white' : 'text-white/90 hover:text-white' }} [text-shadow:0_1px_6px_rgba(0,0,0,0.45)]'">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </nav>

                <!-- Right: QR Portals & Donate Actions -->
                <div class="hidden lg:flex items-center gap-3 shrink-0">
                    <div class="relative" @click.outside="portalsOpen = false">
                        <button @click="portalsOpen = !portalsOpen" type="button"
                                class="inline-flex items-center gap-2 px-4 py-3 rounded-[4px] border text-[13px] font-semibold tracking-wide transition"
                                :class="scrolled
                                    ? 'border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700'
                                    : 'border-white/30 bg-white/10 hover:bg-white/20 text-white backdrop-blur-xs [text-shadow:0_1px_4px_rgba(0,0,0,0.35)]'">
                            <svg class="w-3.5 h-3.5 transition-colors" :class="scrolled ? 'text-kanivu-700' : 'text-peach-100'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h6v6H3V4zm12 0h6v6h-6V4zM3 14h6v6H3v-6zm12 2h2m4 0h-2m-2 4h4"/></svg>
                            <span>{{ $home['header']['portals'] }}</span>
                            <svg class="w-3 h-3 opacity-75 transition-transform" :class="portalsOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div x-show="portalsOpen" x-transition style="display: none;"
                             class="absolute right-0 mt-2 w-56 rounded-[4px] bg-white border border-slate-200 shadow-xl py-1.5 z-50">
                            <a href="{{ route('qr.food') }}" class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-kanivu-700 transition">
                                {{ $home['header']['food_portal'] }}
                            </a>
                            <a href="{{ route('qr.meds') }}" class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-kanivu-700 transition">
                                {{ $home['header']['medicine_portal'] }}
                            </a>
                        </div>
                    </div>

                    <a href="{{ $home['header']['donate_url'] }}"
                       class="px-7 py-3 rounded-[4px] bg-[#FF5700] hover:bg-[#E04D00] text-white text-[13px] font-bold tracking-wide shadow-xs transition whitespace-nowrap">
                        {{ $home['header']['donate_label'] }}
                    </a>
                </div>

                <!-- Tablet/Mobile Action + Hamburger -->
                <div class="flex lg:hidden items-center gap-2.5">
                    <a href="{{ $home['header']['donate_url'] }}"
                       class="hidden sm:inline-block px-4 py-2 rounded-[4px] bg-[#FF5700] hover:bg-[#E04D00] text-white text-xs font-bold transition">
                        {{ $home['header']['donate_label'] }}
                    </a>
                    <button @click="open = !open" type="button"
                            class="p-2 rounded-[4px] border transition"
                            :class="scrolled ? 'border-slate-200 text-slate-700 hover:bg-slate-100' : 'border-white/35 text-white bg-black/20 hover:bg-black/35'"
                            aria-label="Toggle Menu">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path x-show="!open" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                            <path x-show="open" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Clean Mobile & Tablet Navigation Drawer -->
        <div x-show="open" x-transition style="display: none;" class="lg:hidden bg-white border-t border-slate-200 px-4 sm:px-8 py-5 space-y-2 shadow-lg">
            @foreach ($navLinks as $link)
                <a href="{{ route($link['route']) }}"
                   class="block px-3.5 py-2.5 rounded-[4px] text-sm font-medium transition {{ request()->routeIs($link['route']) ? 'bg-peach-50 text-[#FF5700] font-semibold border-l-2 border-[#FF5700]' : 'text-slate-700 hover:bg-slate-50' }}">
                    {{ $link['label'] }}
                </a>
            @endforeach

            <div class="pt-3 mt-2 border-t border-slate-100 grid grid-cols-2 gap-2 text-xs font-semibold">
                <a href="{{ route('qr.food') }}" class="px-3 py-2.5 rounded-[4px] bg-slate-50 border border-slate-200 text-slate-700 text-center">{{ $home['header']['mobile_food'] }}</a>
                <a href="{{ route('qr.meds') }}" class="px-3 py-2.5 rounded-[4px] bg-slate-50 border border-slate-200 text-slate-700 text-center">{{ $home['header']['mobile_medicine'] }}</a>
            </div>

            <div class="pt-2 flex flex-col sm:flex-row gap-2">
                <a href="{{ $home['header']['donate_url'] }}" class="flex-1 text-center px-4 py-2.5 rounded-[4px] text-xs font-bold bg-[#FF5700] text-white">
                    {{ $home['header']['donate_label'] }}
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="flex-1 text-center px-4 py-2.5 rounded-[4px] text-xs font-semibold border border-slate-200 bg-slate-50 text-slate-700">{{ $home['header']['dashboard'] }}</a>
                @else
                    <a href="{{ route('login') }}" class="flex-1 text-center px-4 py-2.5 rounded-[4px] text-xs font-semibold border border-slate-200 bg-slate-50 text-slate-700">{{ $home['header']['login'] }}</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Full-Width Peach Inquiry CTA Banner matching Screenshot 6 -->
    <section class="bg-peach-50 border-t border-peach-100 overflow-hidden">
        <a href="{{ $home['footer']['inquiry_url'] }}" data-animate="fade-up" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-9 flex items-center justify-between gap-4 group">
            <span class="font-display text-3xl sm:text-5xl lg:text-6xl font-bold uppercase tracking-tight text-coral-500 group-hover:text-coral-600 transition">
                {{ $home['footer']['inquiry_banner'] }}
            </span>
            <span class="text-coral-500 group-hover:translate-x-2 transition-transform text-3xl sm:text-5xl font-bold">&rarr;</span>
        </a>
    </section>

    <!-- Clean White 5-Column Footer matching Screenshot 6 -->
    <footer class="bg-white text-slate-600 border-t border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-3 space-y-4">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset($home['footer']['footer_logo_image']) }}" alt="{{ $home['footer']['footer_logo_alt'] }}" class="h-9 w-9">
                    <div>
                        <div class="font-display text-2xl font-bold tracking-wide text-coral-500 leading-none">{{ $home['footer']['name'] }}</div>
                        <div class="text-[11px] font-bold text-kanivu-700 mt-0.5">{{ $home['footer']['local_name'] }}</div>
                    </div>
                </div>
                <p class="text-xs leading-relaxed text-slate-500">
                    {{ $home['footer']['mission'] }}
                </p>
                <div class="flex items-center gap-2 pt-1">
                    <a href="{{ $home['footer_links']['shortcut_1_url'] }}" class="w-8 h-8 rounded-[3px] bg-lavender-100 text-lavender-500 hover:bg-kanivu-700 hover:text-white flex items-center justify-center text-xs font-bold transition">{{ $home['footer_links']['shortcut_1'] }}</a>
                    <a href="{{ $home['footer_links']['shortcut_2_url'] }}" class="w-8 h-8 rounded-[3px] bg-lavender-100 text-lavender-500 hover:bg-kanivu-700 hover:text-white flex items-center justify-center text-xs font-bold transition">{{ $home['footer_links']['shortcut_2'] }}</a>
                    <a href="{{ $home['footer_links']['shortcut_3_url'] }}" class="w-8 h-8 rounded-[3px] bg-lavender-100 text-lavender-500 hover:bg-kanivu-700 hover:text-white flex items-center justify-center text-xs font-bold transition">{{ $home['footer_links']['shortcut_3'] }}</a>
                    <a href="{{ $home['footer_links']['shortcut_4_url'] }}" class="w-8 h-8 rounded-[3px] bg-lavender-100 text-lavender-500 hover:bg-kanivu-700 hover:text-white flex items-center justify-center text-xs font-bold transition">{{ $home['footer_links']['shortcut_4'] }}</a>
                </div>
            </div>

            <div class="lg:col-span-2">
                <h3 class="text-sm font-bold text-[#2B2B2B]">{{ $home['footer_links']['services_heading'] }}</h3>
                <div class="w-6 h-0.5 bg-lavender-500 mt-2 mb-4"></div>
                <ul class="space-y-2.5 text-xs">
                    <li><a href="{{ $home['footer_links']['service_1_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['service_1'] }}</a></li>
                    <li><a href="{{ $home['footer_links']['service_2_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['service_2'] }}</a></li>
                    <li><a href="{{ $home['footer_links']['service_3_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['service_3'] }}</a></li>
                    <li><a href="{{ $home['footer_links']['service_4_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['service_4'] }}</a></li>
                </ul>
            </div>

            <div class="lg:col-span-2">
                <h3 class="text-sm font-bold text-[#2B2B2B]">{{ $home['footer_links']['navigation_heading'] }}</h3>
                <div class="w-6 h-0.5 bg-lavender-500 mt-2 mb-4"></div>
                <ul class="space-y-2.5 text-xs">
                    <li><a href="{{ $home['footer_links']['link_1_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['link_1'] }}</a></li>
                    <li><a href="{{ $home['footer_links']['link_2_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['link_2'] }}</a></li>
                    <li><a href="{{ $home['footer_links']['link_3_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['link_3'] }}</a></li>
                    <li><a href="{{ $home['footer_links']['link_4_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['link_4'] }}</a></li>
                    <li><a href="{{ $home['footer_links']['link_5_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['link_5'] }}</a></li>
                </ul>
            </div>

            <div class="lg:col-span-2">
                <h3 class="text-sm font-bold text-[#2B2B2B]">{{ $home['footer_links']['portal_heading'] }}</h3>
                <div class="w-6 h-0.5 bg-lavender-500 mt-2 mb-4"></div>
                <ul class="space-y-2.5 text-xs">
                    <li>
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="font-bold text-kanivu-700 hover:text-[#FF5700] transition-colors">
                            {{ $home['footer_links']['dashboard'] }} &rarr;
                        </a>
                    </li>
                    <li><a href="{{ route('qr.food') }}" class="hover:text-kanivu-700">{{ $home['footer_links']['portal_1'] }}</a></li>
                    <li><a href="{{ route('qr.meds') }}" class="hover:text-kanivu-700">{{ $home['footer_links']['portal_2'] }}</a></li>
                    <li><a href="{{ $home['footer_links']['portal_3_url'] }}" class="hover:text-kanivu-700">{{ $home['footer_links']['portal_3'] }}</a></li>
                </ul>
            </div>

            <div class="lg:col-span-3">
                <h3 class="text-sm font-bold text-[#2B2B2B]">{{ $home['footer']['contact_heading'] }}</h3>
                <div class="w-6 h-0.5 bg-lavender-500 mt-2 mb-4"></div>
                <p class="text-xs text-slate-500 mb-3">{{ $home['footer']['contact_text'] }}</p>
                <div class="space-y-2">
                    <div class="bg-[#F3F3F3] px-3.5 py-2.5 text-xs text-slate-600 rounded-[2px] space-y-0.5">
                        <div>{{ $home['footer']['address_and_phone'] }}</div>
                        <div class="text-slate-500">{{ $home['footer']['email'] }}</div>
                    </div>
                    <a href="{{ $home['footer']['button_url'] }}" class="block w-full text-center py-2.5 rounded-[2px] bg-peach-50 hover:bg-peach-100 text-coral-500 font-bold text-xs transition">
                        {{ $home['footer']['button'] }}
                    </a>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 border-t border-slate-200 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
            <span>&copy; {{ date('Y') }} {{ $home['footer']['copyright'] }}</span>
            <span>{{ $home['footer']['tagline'] }}</span>
        </div>
    </footer>
</body>
</html>
