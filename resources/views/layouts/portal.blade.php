<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Operations Portal • KANIVU Trust')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/kanivu-mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Malayalam:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased"
      x-data="{ sidebarOpen: false, collapsed: false }"
      @keydown.escape.window="sidebarOpen = false">
    @php $user = auth()->user(); @endphp

    <!-- Mobile Backdrop Overlay -->
    <div x-show="sidebarOpen"
         x-transition.opacity.duration.200ms
         @click="sidebarOpen = false"
         style="display: none;"
         class="no-print fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs lg:hidden"></div>

    <!-- Left Slide-Out / Fixed Sidebar -->
    <aside :class="[
               sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
               collapsed ? 'lg:w-20' : 'lg:w-64'
           ]"
           class="no-print fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col transition-all duration-200 ease-out shadow-lg lg:shadow-none">

        <!-- Sidebar Brand Header -->
        <div class="h-16 px-4 border-b border-slate-200 flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route($user->portalRoute()) }}" class="flex items-center gap-2.5 overflow-hidden">
                <img src="{{ asset('images/kanivu-mark.svg') }}" alt="Kanivu Mark" class="h-9 w-9 shrink-0">
                <div x-show="!collapsed" class="truncate">
                    <div class="text-sm font-extrabold text-kanivu-700 leading-tight">KANIVU PORTAL</div>
                    <div class="text-[11px] font-medium text-slate-500 leading-tight">എന്റെ വീട് കനിവ്</div>
                </div>
            </a>
            <button @click="sidebarOpen = false" type="button" class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Close Sidebar">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Sidebar Navigation Links -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
            @can('view-dashboard')
                <div class="space-y-1">
                    <p x-show="!collapsed" class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Overview</p>
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('dashboard') ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                       title="Dashboard">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span x-show="!collapsed">Dashboard</span>
                    </a>
                </div>
            @endcan

            @canany(['view-food', 'view-qr-food'])
                <div class="space-y-1">
                    <p x-show="!collapsed" class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Food &amp; Donors</p>
                    @can('view-food')
                        <a href="{{ route('food.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('food.*') ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                           title="Food & Reminders">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span x-show="!collapsed">Food &amp; Reminders</span>
                        </a>
                    @endcan
                    @can('view-qr-food')
                        <a href="{{ route('qr.food') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('qr.food') ? 'bg-amber-600 text-white shadow-xs' : 'text-amber-800 bg-amber-50/70 hover:bg-amber-100' }}"
                           title="QR Food Portal">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h6v6H3V4zm12 0h6v6h-6V4zM3 14h6v6H3v-6zm12 2h2m4 0h-2m-2 4h4"/></svg>
                            <span x-show="!collapsed">QR Food Portal</span>
                        </a>
                    @endcan
                </div>
            @endcanany

            @canany(['view-meds', 'view-qr-meds'])
                <div class="space-y-1">
                    <p x-show="!collapsed" class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Resident Care</p>
                    @can('view-meds')
                        @can('manage-meds')
                            <a href="{{ route('meds.index', ['open' => 'add-resident']) }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('meds.*') && request()->query('open') === 'add-resident' ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                               title="Add Resident">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6"/></svg>
                                <span x-show="!collapsed">Add Resident</span>
                            </a>
                        @endcan
                        <a href="{{ route('meds.index') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('meds.*') && request()->query('open') !== 'add-resident' ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                           title="Medicines & Residents">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                            <span x-show="!collapsed">Medicines &amp; Residents</span>
                        </a>
                    @endcan
                    @can('view-qr-meds')
                        <a href="{{ route('qr.meds') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('qr.meds') ? 'bg-emerald-600 text-white shadow-xs' : 'text-emerald-800 bg-emerald-50/70 hover:bg-emerald-100' }}"
                           title="QR Meds Portal">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6"/></svg>
                            <span x-show="!collapsed">QR Meds Portal</span>
                        </a>
                    @endcan
                </div>
            @endcanany

            @can('view-accounting')
                <div class="space-y-1">
                    <p x-show="!collapsed" class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Finance &amp; Audit</p>
                    <a href="{{ route('accounting.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('accounting.*') ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                       title="Ledger Accounting">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span x-show="!collapsed">Accounting &amp; Audit</span>
                    </a>
                </div>
            @endcan

            @canany(['view-monthly-manage', 'view-monthly-entry'])
                <div class="space-y-1">
                    <p x-show="!collapsed" class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Monthly Collection</p>
                    @can('view-monthly-manage')
                        <a href="{{ route('monthly.manage') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('monthly.manage') ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                           title="Manage & Approvals">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span x-show="!collapsed">Manage &amp; Approvals</span>
                        </a>
                    @endcan
                    @can('view-monthly-entry')
                        <a href="{{ route('monthly.entry') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('monthly.entry') ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                           title="Collection Entry">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span x-show="!collapsed">Collection Entry</span>
                        </a>
                    @endcan
                </div>
            @endcanany

        @canany(['view-cms', 'view-qr-codes', 'manage-users'])
            <div class="space-y-1">
                <p x-show="!collapsed" class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Administration</p>
                @can('view-cms')
                    <a href="{{ route('admin.cms.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.cms.*') ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                       title="Website CMS">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span x-show="!collapsed">Website CMS</span>
                    </a>
                @endcan
                @can('view-qr-codes')
                    <a href="{{ route('admin.qr-codes') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.qr-codes') ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                       title="QR Posters">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span x-show="!collapsed">QR Posters</span>
                    </a>
                @endcan
                @can('manage-users')
                    <a href="{{ route('admin.users.index') }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.users.*', 'admin.roles.*') ? 'bg-kanivu-700 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                       title="Users & Roles">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span x-show="!collapsed">Users &amp; Roles</span>
                    </a>
                @endcan
            </div>
        @endcanany
        </nav>

        <!-- Sidebar Bottom Account & Public Site Link -->
        <div class="p-3 border-t border-slate-200 space-y-2 shrink-0 bg-slate-50/70">
            <div x-show="!collapsed" class="px-2 py-1.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 truncate">{{ $user->name }}</p>
                    <p class="line-clamp-2 text-[10px] font-bold uppercase text-kanivu-700 wrap-anywhere" title="{{ $user->roleLabel() }}">{{ $user->roleLabel() }}</p>
                </div>
            </div>
            <a href="{{ route('public.home') }}"
               class="flex items-center justify-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 transition"
               title="Public Website">
                <svg class="w-4 h-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span x-show="!collapsed">Public Site</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 transition"
                        title="Sign Out">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span x-show="!collapsed">Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Wrapper Shifted Right on Desktop -->
    <div :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'" class="min-h-screen flex flex-col transition-all duration-200 print:pl-0">
        <!-- Top Slim Bar with Slide Toggle + Active User -->
        <header class="no-print sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-3">
                <!-- Mobile Slide Drawer Trigger -->
                <button @click="sidebarOpen = true" type="button"
                        class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100"
                        aria-label="Open Sidebar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <!-- Desktop Collapse Toggle -->
                <button @click="collapsed = !collapsed" type="button"
                        class="hidden lg:inline-flex p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100"
                        aria-label="Toggle Sidebar Width">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/></svg>
                </button>
                <span class="text-xs sm:text-sm font-bold text-slate-700 truncate">
                    KANIVU Charitable Trust &bull; Operations
                </span>
            </div>

            <div class="flex shrink-0 items-center gap-2.5">
                <div class="hidden sm:flex items-center gap-2 bg-slate-100 px-3 py-1.5 rounded-full">
                    <span class="text-xs font-semibold text-slate-700">{{ $user->name }}</span>
                    <span class="max-w-48 truncate text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-kanivu-700 text-white" title="{{ $user->roleLabel() }}">{{ $user->roleLabel() }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="sm:hidden">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-rose-700 bg-rose-50">Sign Out</button>
                </form>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
            @if (session('status'))
                <div class="no-print mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center justify-between">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="no-print mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <p class="font-bold mb-1">Please fix the following:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @isset($portalPage)
                @cannot('manage-'.$portalPage)
                    <div class="no-print mb-5 flex items-center gap-2 rounded-xl border border-kanivu-100 bg-kanivu-50 px-4 py-3 text-sm text-kanivu-900">
                        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                        </svg>
                        <span><strong>Read only</strong> &middot; You can view this page. Changes are disabled.</span>
                    </div>
                @endcannot
            @endisset

            @yield('content')
        </main>
    </div>
</body>
</html>
