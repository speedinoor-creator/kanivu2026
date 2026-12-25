@extends('layouts.portal', ['portalPage' => 'cms'])

@section('title', 'Website CMS & Inquiries • KANIVU Trust')

@section('content')
<div class="space-y-6" x-data="{
    tab: '{{ in_array(request('tab'), ['home', 'gallery', 'announcements', 'inquiries'], true) ? request('tab') : 'pages' }}',
    selectTab(key) {
        this.tab = key;
        const url = new URL(location.href);
        url.searchParams.set('tab', key);
        history.replaceState(null, '', url);
    }
}">
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Website CMS</h1>
            <p class="mt-1 text-sm text-slate-500">Public pages, announcements, photos and visitor inquiries.</p>
        </div>
        <nav aria-label="Website sections" class="flex max-w-full flex-wrap gap-1 rounded-2xl border border-slate-200 bg-white p-1.5 text-xs font-bold">
            <button type="button" @click="selectTab('home')" :aria-pressed="tab === 'home'"
                    :class="tab === 'home' ? 'bg-kanivu-700 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="cursor-pointer rounded-xl px-3 py-2 transition">Home page</button>
            @foreach (['pages' => ['Pages', $pages], 'announcements' => ['Announcements', $announcements], 'gallery' => ['Gallery', $galleryItems], 'inquiries' => ['Inquiries', $inquiries]] as $key => [$label, $items])
                <button type="button" @click="selectTab('{{ $key }}')" :aria-pressed="tab === '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-kanivu-700 text-white' : 'text-slate-600 hover:bg-slate-100'"
                        class="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2 transition">
                    {{ $label }}
                    <span class="rounded-md px-1.5 py-0.5 text-[10px]" :class="tab === '{{ $key }}' ? 'bg-white/20' : 'bg-slate-100'">{{ $items->count() }}</span>
                </button>
            @endforeach
        </nav>
    </header>

    <!-- TAB 1: EDIT 5 PUBLIC PAGES -->
    <div x-show="tab === 'pages'" class="space-y-6">
        @foreach ($pages as $page)
            @if ($page->slug === 'home')
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-5">
                    <div>
                        <h2 class="font-extrabold text-slate-900">Home Page</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $page->title }}</p>
                    </div>
                    <button type="button" @click="selectTab('home')" class="cursor-pointer rounded-xl bg-kanivu-700 px-4 py-2.5 text-xs font-bold text-white">{{ auth()->user()->can('manage-cms') ? 'Edit' : 'View' }} Home Page</button>
                </div>
                @continue
            @endif
            @can('manage-cms')
                <form method="POST" action="{{ route('admin.cms.pages.update', $page) }}" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                    @csrf @method('PUT')
            @else
                <fieldset disabled class="min-w-0 space-y-4 rounded-2xl border border-slate-200 bg-white p-6">
            @endcan
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <span class="text-xs font-mono font-bold uppercase px-2 py-0.5 rounded bg-kanivu-50 text-kanivu-700">/{{ $page->slug === 'home' ? '' : $page->slug }}</span>
                        <h2 class="text-base font-extrabold text-slate-900 inline ml-2">{{ ucfirst($page->slug) }} Page</h2>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-600">
                        <input type="checkbox" name="is_published" value="1" @checked($page->is_published) class="rounded border-slate-300 text-kanivu-700">
                        Published
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Page Title *</label>
                        <input type="text" name="title" value="{{ $page->title }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Hero Badge</label>
                        <input type="text" name="hero_badge" value="{{ $page->hero_badge }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Subtitle</label>
                    <input type="text" name="subtitle" value="{{ $page->subtitle }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Main Content *</label>
                    <textarea name="body" rows="4" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ $page->body }}</textarea>
                </div>

                @if ($page->slug === 'contact')
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-kanivu-50/70 p-4 rounded-xl border border-kanivu-100">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Address</label>
                            <input type="text" name="address" value="{{ $page->extra_data['address'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Phone</label>
                            <input type="text" name="phone" value="{{ $page->extra_data['phone'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Email</label>
                            <input type="text" name="email" value="{{ $page->extra_data['email'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Bank Name</label>
                            <input type="text" name="bank_name" value="{{ $page->extra_data['bank_name'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Account No</label>
                            <input type="text" name="account_number" value="{{ $page->extra_data['account_number'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">IFSC &amp; UPI</label>
                            <div class="grid grid-cols-2 gap-1">
                                <input type="text" name="ifsc" value="{{ $page->extra_data['ifsc'] ?? '' }}" placeholder="IFSC" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                <input type="text" name="upi_id" value="{{ $page->extra_data['upi_id'] ?? '' }}" placeholder="UPI ID" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                            </div>
                        </div>
                    </div>
                @endif

                @can('manage-cms')
                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2 rounded-xl bg-kanivu-700 hover:bg-kanivu-900 text-white text-xs font-bold">Save {{ ucfirst($page->slug) }} Page</button>
                    </div>
                @endcan
            @can('manage-cms')
                </form>
            @else
                </fieldset>
            @endcan
        @endforeach
    </div>

    <!-- TAB 2: ANNOUNCEMENTS -->
    <div x-show="tab === 'announcements'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    @can('manage-cms')
        <form method="POST" action="{{ $editingNews ? route('admin.cms.announcements.update', $editingNews) : route('admin.cms.announcements.store') }}" class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 space-y-3 h-fit">
            @csrf
            @if ($editingNews)
                @method('PATCH')
            @endif
            <h2 class="font-extrabold text-slate-900">{{ $editingNews ? 'Edit announcement' : 'New announcement' }}</h2>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Title *</label>
                <input type="text" name="title" value="{{ old('title', $editingNews?->title) }}" required maxlength="180" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Summary *</label>
                <textarea name="summary" rows="3" required maxlength="1500" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('summary', $editingNews?->summary) }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Publish Date *</label>
                    <input type="date" name="published_at" value="{{ old('published_at', ($editingNews?->published_at ?? today())->toDateString()) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Expires On</label>
                    <input type="date" name="expires_at" value="{{ old('expires_at', $editingNews?->expires_at?->toDateString()) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs font-bold text-slate-600">
                <input type="hidden" name="is_pinned" value="0">
                <input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned', $editingNews?->is_pinned)) class="rounded border-slate-300"> Pin to top of Home page
            </label>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-kanivu-700 text-white text-xs font-bold">{{ $editingNews ? 'Save Changes' : 'Publish Announcement' }}</button>
            @if ($editingNews)
                <a href="{{ route('admin.cms.index', ['tab' => 'announcements']) }}" class="block text-center text-xs font-bold text-kanivu-700">Cancel</a>
            @endif
        </form>
    @endcan
        <div class="{{ auth()->user()->can('manage-cms') ? 'lg:col-span-8' : 'lg:col-span-12' }} space-y-3">
            @forelse ($announcements as $ann)
                <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-2 py-0.5 rounded-full font-bold {{ $ann->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $ann->is_active ? 'Active' : 'Hidden' }}</span>
                            @if ($ann->is_pinned)<span class="px-2 py-0.5 rounded-full font-bold bg-kanivu-100 text-kanivu-700">Pinned</span>@endif
                            <span class="text-slate-400">{{ $ann->published_at->format('d M Y') }}</span>
                        </div>
                        <h3 class="font-bold text-slate-900 mt-1">{{ $ann->title }}</h3>
                        <p class="text-xs text-slate-600 mt-1">{{ $ann->summary }}</p>
                    </div>
                    @can('manage-cms')
                        <div class="flex gap-2 shrink-0">
                            <a href="{{ route('admin.cms.index', ['tab' => 'announcements', 'edit' => $ann->id]) }}" class="px-3 py-1.5 rounded-lg bg-kanivu-50 text-kanivu-700 text-xs font-bold">Edit</a>
                            <form method="POST" action="{{ route('admin.cms.announcements.toggle', $ann) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-bold">{{ $ann->is_active ? 'Hide' : 'Show' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.cms.announcements.destroy', $ann) }}" onsubmit="return confirm('Delete announcement?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-bold">Delete</button>
                            </form>
                        </div>
                    @endcan
                </div>
            @empty
                <p class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600">No announcements yet.</p>
            @endforelse
        </div>
    </div>

    <div x-data="galleryEditor({{ $galleryUploadLimit }})" @edit-home-image="openHomeImage($event.detail)">
        @include('admin.cms.home', ['page' => $pages->firstWhere('slug', 'home')])
        @include('admin.cms.gallery')
    </div>

    <!-- TAB 4: INQUIRIES -->
    <div x-show="tab === 'inquiries'" class="space-y-4">
        @forelse ($inquiries as $inq)
            @can('manage-cms')
                <form method="POST" action="{{ route('admin.cms.inquiries.update', $inq) }}" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                    @csrf @method('PATCH')
            @else
                <fieldset disabled class="min-w-0 space-y-3 rounded-2xl border border-slate-200 bg-white p-5">
            @endcan
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase px-2 py-0.5 rounded-full bg-kanivu-100 text-kanivu-800">{{ $inq->typeLabel() }}</span>
                        <h3 class="font-extrabold text-slate-900 mt-1">{{ $inq->subject }}</h3>
                        <p class="text-xs text-slate-500">From: {{ $inq->name }} &bull; {{ $inq->phone ?? 'No phone' }} &bull; {{ $inq->email ?? 'No email' }} &bull; {{ $inq->created_at->format('d M Y h:i A') }}</p>
                    </div>
                    <select name="status" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-bold bg-white">
                        @foreach ($inquiryStatuses as $k => $label)
                            <option value="{{ $k }}" @selected($inq->status === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-sm text-slate-700 bg-slate-50 rounded-xl p-3">{{ $inq->message }}</p>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" name="admin_notes" value="{{ $inq->admin_notes }}" placeholder="Staff follow-up notes..." class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    @can('manage-cms')
                        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">Update Inquiry</button>
                    @endcan
                </div>
            @can('manage-cms')
                </form>
            @else
                </fieldset>
            @endcan
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500 text-sm">No website inquiries yet.</div>
        @endforelse
    </div>
</div>
@endsection

