@extends('layouts.public')

@section('title', 'Staff & Caretaker Login • KANIVU Charitable Trust')

@section('content')
<div class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl shadow-sm border border-kanivu-100 p-8">
        <div class="text-center mb-6">
            <img src="{{ asset('images/kanivu-logo.svg') }}" alt="Kanivu Trust Logo" class="h-24 mx-auto mb-3">
            <h1 class="text-xl font-extrabold text-kanivu-900">Operations &amp; QR Portal Sign-In</h1>
            <p class="text-sm text-slate-500 mt-1">Sign in with your assigned username and password.</p>
        </div>

        @if ($intendedUrl)
            <div class="mb-5 rounded-xl bg-kanivu-50 border border-kanivu-200 px-4 py-3 text-xs font-semibold text-kanivu-700">
                QR Destination detected: After signing in, you will be redirected straight to
                <span class="underline break-all">{{ $intendedUrl }}</span>.
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf
            <div>
                <label for="username" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username"
                       placeholder="e.g. admin, staff, caretaker, accountant"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-kanivu-600 focus:ring-2 focus:ring-kanivu-200 outline-none">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wide text-slate-600 mb-1.5">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-kanivu-600 focus:ring-2 focus:ring-kanivu-200 outline-none">
            </div>

            <label class="flex items-center gap-2 text-xs font-medium text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-kanivu-700 focus:ring-kanivu-600">
                Keep me signed in on this trusted device
            </label>

            <button type="submit" aria-live="polite" class="group w-full cursor-pointer rounded-xl bg-kanivu-700 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-kanivu-900">
                <span class="group-aria-busy:hidden">Sign In to Portal</span>
                <span class="loading-label hidden items-center justify-center gap-2 group-aria-busy:flex">
                    <span aria-hidden="true" class="size-4 rounded-full border-2 border-white/40 border-t-white motion-safe:animate-spin"></span>
                    Signing in…
                </span>
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-xs text-slate-500 space-y-1">
            <p class="font-bold text-slate-600">Seeded Role Accounts (Local / Demo):</p>
            <p><span class="font-semibold">Admin:</span> <code>admin</code> / <code>Kanivu@2026</code></p>
            <p><span class="font-semibold">Staff (CMS &amp; Food):</span> <code>staff</code> / <code>Staff@2026</code></p>
            <p><span class="font-semibold">Caretaker (Meds):</span> <code>caretaker</code> / <code>Care@2026</code></p>
            <p><span class="font-semibold">Accountant:</span> <code>accountant</code> / <code>Audit@2026</code></p>
        </div>
    </div>
</div>
@endsection

