@if ($page)
    <section x-show="tab === 'home'" style="display:none" x-data="{ current: 'hero' }" class="scroll-mt-20 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">Home page</h2>
                <p class="mt-1 text-sm text-slate-500">Choose a section to see its content.</p>
            </div>
            <a href="{{ route('public.home') }}" target="_blank" rel="noopener" class="rounded-xl border border-kanivu-200 bg-white px-4 py-2.5 text-sm font-bold text-kanivu-700">View home page ↗</a>
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-[15rem_minmax(0,1fr)]">
            <select aria-label="Home page section" x-model="current" class="w-full rounded-xl border border-slate-200 bg-white p-3 text-sm font-bold lg:hidden">
                @foreach ($sections as $id => $section)
                    <option value="{{ $id }}">{{ $section['label'] }}</option>
                @endforeach
                <option value="general">Page details & main text</option>
            </select>
            <nav class="sticky top-20 hidden max-h-[calc(100dvh-7rem)] space-y-1 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 lg:block" aria-label="Home page sections">
                @foreach ($sections + ['general' => ['label' => 'Page details & main text']] as $id => $section)
                    @if (in_array($id, ['hero', 'slideshow', 'updates', 'header', 'general']))
                        <p class="px-3 pt-3 pb-1 text-[10px] font-extrabold uppercase tracking-widest text-slate-500">
                            {{ ['hero' => 'Page content', 'slideshow' => 'Slideshow', 'updates' => 'Updates & support', 'header' => 'Site-wide', 'general' => 'Settings'][$id] }}
                        </p>
                    @endif
                    <button type="button" @click="current = '{{ $id }}'; $el.closest('section').scrollIntoView({block: 'start'})"
                            :aria-pressed="current === '{{ $id }}'" :class="current === '{{ $id }}' ? 'bg-kanivu-100 text-kanivu-900' : 'text-slate-600 hover:bg-slate-50'"
                            class="block w-full cursor-pointer rounded-xl px-3 py-2.5 text-left text-xs font-bold">{{ $section['label'] }}</button>
                @endforeach
            </nav>
            <div class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                @foreach ($sections as $id => $section)
                    @can('manage-cms')
                        <form x-show="current === '{{ $id }}'" x-data="homeSection" method="POST" enctype="multipart/form-data"
                              action="{{ route('admin.cms.home.update', $id) }}" @submit.prevent="saveSection($el)" @input="markDirty()"
                              @beforeunload.window="if (dirty) $event.preventDefault()" class="space-y-5">
                            @csrf @method('PATCH')
                    @else
                        <fieldset disabled x-show="current === '{{ $id }}'" class="min-w-0 space-y-5">
                    @endcan
                        <h3 class="text-lg font-extrabold text-slate-900">{{ $section['label'] }}</h3>
                        @if (in_array($id, ['header', 'footer', 'footer_links']))
                            <p class="text-sm text-slate-600">These settings apply to every public page.</p>
                        @elseif ($id === 'spotlight')
                            <p class="text-sm text-slate-600">The default photo comes from the featured gallery. Meal bookings come from Food &amp; Reminders.</p>
                        @elseif (in_array($id, ['giving', 'updates']))
                            <p class="text-sm text-slate-600">View individual news items in <button type="button" @click="selectTab('announcements')" class="cursor-pointer font-bold text-kanivu-700 underline">Announcements</button>.</p>
                        @endif
                        <fieldset @can('manage-cms') :disabled="saving" @endcan class="grid min-w-0 gap-4 sm:grid-cols-2">
                            @foreach ($section['fields'] as $field => $default)
                                @php
                                    $value = $home[$id][$field];
                                    $label = \Illuminate\Support\Str::headline(str_replace(['_alt', 'eyebrow', 'cta_'], ['_alt_text', 'small_heading', 'button_'], $field));
                                    $isLink = str_ends_with($field, '_url');
                                @endphp
                                @if (str_ends_with($field, '_image'))
                                    @php
                                        $original = $default ? asset($default) : ($galleryItems->firstWhere('is_featured', true)?->image_url ?? asset('images/theme/food-seva.jpg'));
                                    @endphp
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 sm:col-span-2">
                                        <p class="mb-2 text-xs font-bold text-slate-700">{{ $label }}</p>
                                        <img src="{{ $value ? asset($value) : $original }}" data-original="{{ $original }}" data-key="{{ $field }}" alt="{{ $label }}"
                                             loading="lazy" class="h-48 w-full rounded-lg bg-slate-200 object-contain">
                                        @can('manage-cms')
                                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
                                                <button type="button" @click="editImage($el.parentElement.previousElementSibling)" class="cursor-pointer rounded-lg bg-kanivu-700 px-4 py-2.5 text-white hover:bg-kanivu-900">Change or crop image</button>
                                                <button type="button" @click="changeImage($el.parentElement.previousElementSibling, null)" class="cursor-pointer px-2 py-2 text-kanivu-700 hover:underline">Restore default</button>
                                            </div>
                                        @endcan
                                    </div>
                                @elseif (str_contains($field, 'description') || strlen($default) > 90)
                                    <label class="text-xs font-bold text-slate-700 sm:col-span-2">{{ $label }}
                                        <textarea name="{{ $field }}" maxlength="2000" rows="3" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium">{{ $value }}</textarea>
                                    </label>
                                @else
                                    <label class="text-xs font-bold text-slate-700">{{ $label }}
                                        <input name="{{ $field }}" value="{{ $value }}" @required($isLink || $field === 'meals_number')
                                               @if ($field === 'meals_number') type="number" min="0" max="999999999" @else type="text" maxlength="{{ $isLink ? 500 : 2000 }}" @endif
                                               class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium">
                                    </label>
                                @endif
                            @endforeach
                        </fieldset>
                        @can('manage-cms')
                            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-4">
                                <p role="status" :class="error ? 'text-rose-700' : 'text-emerald-700'" class="text-sm font-semibold" x-text="error || status"></p>
                                <span x-show="dirty && !error" class="text-xs font-medium text-slate-500">Unsaved changes</span>
                                <button type="submit" :disabled="saving" x-text="saving ? 'Saving…' : 'Save section'" class="cursor-pointer rounded-xl bg-kanivu-700 px-5 py-3 text-sm font-bold text-white disabled:opacity-50"></button>
                            </div>
                        @endcan
                    @can('manage-cms')
                        </form>
                    @else
                        </fieldset>
                    @endcan
                @endforeach

                @can('manage-cms')
                    <form x-show="current === 'general'" method="POST" action="{{ route('admin.cms.pages.update', $page) }}" class="space-y-4">
                        @csrf @method('PUT')
                @else
                    <fieldset disabled x-show="current === 'general'" class="min-w-0 space-y-5">
                @endcan
                    <h3 class="text-lg font-extrabold text-slate-900">Page details &amp; main text</h3>
                    <label class="block text-xs font-bold text-slate-700">Browser title
                        <input name="title" value="{{ $page->title }}" maxlength="160" required class="mt-1.5 block w-full rounded-xl border border-slate-300 p-3 text-sm font-medium">
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Search description
                        <textarea name="meta_description" maxlength="255" rows="3" class="mt-1.5 block w-full rounded-xl border border-slate-300 p-3 text-sm font-medium">{{ $page->meta_description }}</textarea>
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Main text under Our goal &amp; impact
                        <textarea name="body" rows="10" required class="mt-1.5 block w-full rounded-xl border border-slate-300 p-3 text-sm font-medium">{{ $page->body }}</textarea>
                    </label>
                    <input type="hidden" name="is_published" value="0">
                    <label class="flex items-center gap-2 text-sm font-bold text-slate-700"><input type="checkbox" name="is_published" value="1" @checked($page->is_published)>Published</label>
                    @can('manage-cms')
                        <button class="rounded-xl bg-kanivu-700 px-5 py-3 text-sm font-bold text-white">Save Home Page</button>
                    @endcan
                @can('manage-cms')
                    </form>
                @else
                    </fieldset>
                @endcan
            </div>
        </div>
    </section>
@endif
