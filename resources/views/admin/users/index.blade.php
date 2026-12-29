@extends('layouts.portal')

@section('title', 'Users & Role Access • KANIVU Trust')

@section('content')
<header class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Users &amp; Roles</h1>
        <p class="mt-1 text-sm text-slate-600">Assign Administrator or custom roles created here. Administrator always has full access.</p>
    </div>
    @if ($rolesReady)
        <a href="{{ route('admin.roles.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-kanivu-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-kanivu-900">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m12 3 8 3v6c0 4-4 7-8 9-4-2-8-5-8-9V6l8-3Zm-3 9 2 2 4-4"/>
            </svg>
            Manage Roles
        </a>
    @endif
</header>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 h-fit">
        @unless ($rolesReady)
            <h2 class="text-lg font-extrabold text-slate-900">Finish setting up roles</h2>
            <p class="mt-2 text-sm text-slate-600">Complete this one-time database update to add users and assign roles. Your existing accounts and passwords will stay the same.</p>
            <form method="POST" action="{{ route('admin.roles.setup') }}" class="mt-4">
                @csrf
                <button type="submit" class="w-full cursor-pointer rounded-xl bg-kanivu-700 py-2.5 text-sm font-bold text-white hover:bg-kanivu-900">Set up roles</button>
            </form>
        @else
        <h2 class="text-lg font-extrabold text-slate-900 mb-3">{{ $editing ? 'Edit Roles' : 'Add User' }}</h2>
        <form method="POST" action="{{ $editing ? route('admin.users.update', $editing) : route('admin.users.store') }}" class="space-y-4">
            @csrf
            @if ($editing)
                @method('PATCH')
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="text-sm font-bold text-slate-900">{{ $editing->name }}</p>
                    <p class="text-xs text-slate-600">{{ '@'.$editing->username }}</p>
                </div>
            @else
                @foreach (['name' => 'Full Name', 'username' => 'Username', 'email' => 'Email', 'phone' => 'Phone'] as $field => $label)
                    <div>
                        <label for="{{ $field }}" class="block text-xs font-bold text-slate-600 mb-1">{{ $label }} {{ $field === 'phone' ? '' : '*' }}</label>
                        <input id="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" name="{{ $field }}" value="{{ old($field) }}"
                               @required($field !== 'phone') class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                @endforeach
                <div>
                    <label for="password" class="block text-xs font-bold text-slate-600 mb-1">Password (min 8 chars) *</label>
                    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            @endif

            <fieldset>
                <legend class="text-sm font-bold text-slate-900">Assign Roles *</legend>
                <p class="mt-1 mb-3 text-xs text-slate-600">The highest access from any selected role applies on each page. Administrator grants full access to everything.</p>
                <div class="space-y-2">
                    @foreach ($roles as $key => $label)
                        @php
                            $locked = $editing?->is(auth()->user()) && $key === \App\Models\User::ROLE_ADMIN;
                            $selected = in_array($key, (array) old('roles', $editing?->roleKeys() ?? []), true);
                        @endphp
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold has-checked:bg-kanivu-50 has-checked:border-kanivu-400">
                            @if ($locked)
                                <input type="hidden" name="roles[]" value="{{ $key }}">
                            @endif
                            <input type="checkbox" name="roles[]" value="{{ $key }}" @checked($locked || $selected) @disabled($locked)
                                   class="mt-0.5 size-4 shrink-0 accent-kanivu-700">
                            <span class="min-w-0 wrap-anywhere">
                                {{ $label }}
                                @foreach ($access[$key] as $level => $pages)
                                    <span class="mt-1 block text-xs leading-relaxed font-medium text-slate-600">
                                        <strong class="{{ $level === 'full' ? 'text-emerald-700' : 'text-kanivu-700' }}">{{ $level === 'full' ? 'Full access' : 'Read only' }}</strong>
                                        &middot; {{ implode(', ', $pages) }}
                                    </span>
                                @endforeach
                            </span>
                        </label>
                    @endforeach
                </div>
                @if ($editing?->is(auth()->user()))
                    <p class="mt-2 text-xs text-slate-600">You must keep your own Administrator role.</p>
                @endif
            </fieldset>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-kanivu-700 hover:bg-kanivu-900 text-white text-sm font-bold">
                {{ $editing ? 'Save Changes' : 'Create Account' }}
            </button>
            @if ($editing)
                <a href="{{ route('admin.users.index') }}" class="block text-center text-sm font-semibold text-kanivu-700 hover:underline">Cancel</a>
            @endif
        </form>
        @endunless
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="font-extrabold text-slate-900">Trust Portal Users &amp; Roles</h2>
        </div>
        <div class="@container">
            <table class="block @xl:table w-full text-sm text-left">
                <thead class="hidden @xl:table-header-group bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Name &amp; Username</th>
                        <th class="px-4 py-3">Roles</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="block @xl:table-row-group divide-y divide-slate-100">
                    @foreach ($users as $u)
                        <tr @class(['grid grid-cols-[1fr_auto] items-center py-2 @xl:table-row', 'bg-kanivu-50' => $editing?->is($u)])>
                            <td class="col-span-2 px-4 py-2 @xl:py-3 wrap-anywhere">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500">@<span>{{ $u->username }}</span> &bull; {{ $u->email }}</div>
                            </td>
                            <td class="col-span-2 px-4 py-1 @xl:py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($u->roleKeys() as $role)
                                        <span class="wrap-anywhere px-2.5 py-1 rounded-full text-xs font-bold bg-kanivu-100 text-kanivu-900">{{ $roles[$role] ?? ucfirst($role) }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $u->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-x-3 gap-y-1 text-xs font-bold text-kanivu-700">
                                    @if ($rolesReady)
                                        <a href="{{ route('admin.users.edit', $u) }}" aria-label="Edit roles for {{ $u->name }}" class="rounded-lg border border-kanivu-200 px-3 py-1.5 hover:bg-kanivu-100">Edit</a>
                                    @endif
                                    @unless ($u->is(auth()->user()))
                                        <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="hover:underline">
                                                {{ $u->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

