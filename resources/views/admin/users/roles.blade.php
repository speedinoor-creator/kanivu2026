@extends('layouts.portal')

@section('title', 'Manage Roles • KANIVU Trust')

@section('content')
<a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-kanivu-700 hover:underline">
    <span aria-hidden="true">&larr;</span> Users &amp; Roles
</a>
<header class="mt-3 mb-6">
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Manage Roles</h1>
    <p class="mt-1 text-sm text-slate-600">Create a role once and assign it to as many users as you need. Only Administrators can manage users and roles.</p>
</header>
<div class="grid items-start gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ $editing ? route('admin.roles.update', $editing) : route('admin.roles.store') }}"
          class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-2">
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif
        <div class="p-5 sm:p-6">
            <h2 class="text-lg font-extrabold text-slate-900">{{ $editing ? 'Edit Role' : 'Create Role' }}</h2>
            @if ($editing)
                <p class="mt-1 text-sm text-amber-800">Saving changes will update access for everyone assigned to this role.</p>
            @endif
            <label for="role-name" class="mt-4 mb-1.5 block text-xs font-bold text-slate-600">Role name *</label>
            <input id="role-name" type="text" name="name" required maxlength="60" placeholder="e.g. Food Coordinator"
                   value="{{ old('name', $editing?->name) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:outline-kanivu-700">
        </div>
        <div class="border-y border-slate-200 bg-slate-50 px-5 py-3 sm:px-6">
            <h3 class="text-sm font-extrabold text-slate-900">Page permissions</h3>
            <p class="mt-1 text-xs leading-relaxed text-slate-600">Read only includes viewing, printing and exporting available reports. Full access allows changes, including deletion where available. To keep records read-only, check the matching QR portal too.</p>
        </div>
        @php
            $permissions = old('permissions', $editing?->permissions ?? []);
        @endphp
        <div class="divide-y divide-slate-100 px-5 sm:px-6">
            @foreach ($pages as $key => $page)
                <fieldset class="min-w-0 py-3">
                    <legend class="sr-only">{{ $page['label'] }} access</legend>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-sm font-bold text-slate-800">
                            {{ $page['label'] }}
                            @if ($key === 'dashboard')
                                <p class="mt-0.5 text-xs font-normal text-slate-500">Full access adds shortcuts to allowed tasks.</p>
                            @elseif ($key === 'qr-codes')
                                <p class="mt-0.5 text-xs font-normal text-slate-500">Full access adds the print shortcut.</p>
                            @endif
                        </div>
                        <div class="grid w-full grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1 sm:w-auto">
                            @foreach (['' => 'No access', 'read' => 'Read only', 'full' => 'Full access'] as $value => $label)
                                <label class="cursor-pointer rounded-lg px-1 py-2 text-center text-xs font-bold text-slate-600 hover:bg-white has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-kanivu-700 has-checked:bg-kanivu-700 has-checked:text-white sm:px-3">
                                    <input type="radio" name="permissions[{{ $key }}]" value="{{ $value }}" class="sr-only" @checked(($permissions[$key] ?? '') === $value)>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </fieldset>
            @endforeach
        </div>
        <div class="flex items-center justify-end gap-4 border-t border-slate-200 p-5 sm:px-6">
            <a href="{{ $editing ? route('admin.roles.index') : route('admin.users.index') }}" class="text-sm font-bold text-slate-600 hover:underline">Cancel</a>
            <button type="submit" class="cursor-pointer rounded-xl bg-kanivu-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-kanivu-900">{{ $editing ? 'Save Changes' : 'Create Role' }}</button>
        </div>
    </form>

    <aside class="min-w-0 rounded-2xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between gap-2 border-b border-slate-100 p-5">
            <h2 class="font-extrabold text-slate-900">Custom roles ({{ $roles->count() }})</h2>
            @if ($editing)
                <a href="{{ route('admin.roles.index') }}" class="text-xs font-bold text-kanivu-700 hover:underline">+ New role</a>
            @endif
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($roles as $role)
                <li @class(['flex items-start justify-between gap-3 p-5', 'bg-kanivu-50' => $editing?->is($role)])>
                    <div class="min-w-0">
                        <h3 class="mb-2 text-sm font-bold wrap-anywhere text-slate-900">{{ $role->name }}</h3>
                        @foreach ($role->permissions as $key => $access)
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                {{ $pages[$key]['label'] }}
                                <span class="font-bold {{ $access === 'full' ? 'text-emerald-700' : 'text-kanivu-700' }}">&middot; {{ $access === 'full' ? 'Full access' : 'Read only' }}</span>
                            </p>
                        @endforeach
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <a href="{{ route('admin.roles.edit', $role) }}" aria-label="Edit {{ $role->name }}" class="rounded-lg border border-kanivu-200 px-3 py-1.5 text-xs font-bold text-kanivu-700 hover:bg-kanivu-100">Edit</a>
                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete this role and remove it from assigned users?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50">Delete</button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="p-5 text-sm leading-relaxed text-slate-600">Your custom roles will appear here. Once saved, each role is available under Assign Roles when you add or edit a user.</li>
            @endforelse
        </ul>
        <p class="border-t border-slate-100 p-5 text-xs leading-relaxed text-slate-600">Administrator is a protected built-in role with full access. If you assign multiple custom roles, the highest access on each page applies.</p>
    </aside>
</div>
@endsection
