<section x-show="tab === 'gallery'" style="display:none" class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Photo gallery</h2>
            <select x-model="filter" aria-label="Filter photos by category" class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700">
                <option value="">All categories ({{ $galleryItems->count() }})</option>
                @foreach ($galleryItems->groupBy('category') as $category => $items)
                    <option value="{{ $category }}">{{ $items->first()->categoryLabel() }} ({{ $items->count() }})</option>
                @endforeach
            </select>
        </div>
        @can('manage-cms')
            <button type="button" @click="openEditor()" class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-kanivu-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-kanivu-900">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V3m-5 5 5-5 5 5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4"/></svg>
                Upload Image
            </button>
        @endcan
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($galleryItems as $item)
            @php
                $photo = [
                    'url' => route('admin.cms.gallery.update', $item),
                    'image' => $item->image_url,
                    'title' => $item->title,
                    'caption' => $item->caption,
                    'category' => $item->category,
                    'event_date' => $item->event_date?->format('Y-m-d'),
                    'is_featured' => $item->is_featured,
                ];
            @endphp
            <article x-show="!filter || filter === @js($item->category)" class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="relative aspect-[16/10] bg-slate-100">
                    <img src="{{ $item->image_url }}" alt="{{ $item->title }}" loading="lazy" class="absolute inset-0 size-full object-cover">
                    @if ($item->is_featured)
                        <span class="absolute left-3 top-3 flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-kanivu-900 shadow-sm">
                            <svg class="size-3.5 fill-kanivu-700" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 3 6.6 7.3.8-5.4 5 1.5 7.2-6.4-3.7-6.4 3.7 1.5-7.2-5.4-5 7.3-.8z"/></svg>
                            Featured
                        </span>
                    @endif
                </div>
                <div class="flex-1 space-y-1.5 p-4 wrap-anywhere">
                    <div class="flex flex-wrap items-center justify-between gap-1 text-[11px] font-bold">
                        <span class="uppercase tracking-wide text-kanivu-700">{{ $item->categoryLabel() }}</span>
                        <span class="text-slate-500">{{ $item->event_date?->format('d M Y') }}</span>
                    </div>
                    <h3 class="font-extrabold leading-snug text-slate-900">{{ $item->title }}</h3>
                    @if ($item->caption)
                        <p class="line-clamp-2 text-sm leading-relaxed text-slate-500">{{ $item->caption }}</p>
                    @endif
                </div>
                @can('manage-cms')
                    <div class="mx-4 flex items-center justify-between border-t border-slate-100 py-3 text-xs font-bold">
                        <button type="button" @click="openEditor(@js($photo))" aria-label="Edit {{ $item->title }}" class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-kanivu-50 px-3 py-2 text-kanivu-700 hover:bg-kanivu-100">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M4 16 17 3a2 2 0 0 1 3 0l1 1a2 2 0 0 1 0 3L8 20l-5 1 1-5Zm11-11 4 4"/></svg>
                            Edit photo
                        </button>
                        <form method="POST" action="{{ route('admin.cms.gallery.destroy', $item) }}" onsubmit="return confirm('Remove this photo from the gallery?')">
                            @csrf @method('DELETE')
                            <button class="cursor-pointer rounded-lg px-2 py-2 text-rose-600 hover:bg-rose-50" aria-label="Remove {{ $item->title }}">Remove</button>
                        </form>
                    </div>
                @endcan
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">Upload your first photo to start the gallery.</div>
        @endforelse
    </div>

</section>

@can('manage-cms')
    <dialog x-ref="dialog" @close="clearImage()" @cancel="if (busy) $event.preventDefault()" aria-labelledby="gallery-heading"
            class="m-auto max-h-[94dvh] w-[min(960px,95vw)] overflow-y-auto rounded-2xl bg-white text-slate-900 shadow-xl backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm">
        <form x-ref="form" method="POST" enctype="multipart/form-data" data-create="{{ route('admin.cms.gallery.store') }}" @submit.prevent="save()">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h2 id="gallery-heading" class="text-lg font-extrabold" x-text="homeTarget ? 'Home page image' : (editing ? 'Edit photo' : 'Upload a photo')"></h2>
                <button type="button" :disabled="busy" @click="$refs.dialog.close()" aria-label="Close editor" class="cursor-pointer rounded-full bg-slate-100 p-2 hover:bg-slate-200">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M6 18 18 6"/></svg>
                </button>
            </div>
            <fieldset :disabled="busy" class="grid min-w-0 gap-6 p-5" :class="homeTarget ? 'mx-auto max-w-2xl' : 'md:grid-cols-[1.25fr_1fr]'">
                <div class="min-w-0 space-y-3" @dragover.prevent="dragging = true" @dragleave.self="dragging = false" @drop.prevent="chooseFile($event.dataTransfer.files[0])">
                    <input x-ref="picker" type="file" class="hidden" accept="image/jpeg,image/png,image/webp" @change="chooseFile($event.target.files[0]); $event.target.value = ''">
                    <button x-show="!ready" type="button" @click="$refs.picker.click()" :disabled="loading"
                            :class="dragging ? 'border-kanivu-700 bg-kanivu-100' : 'border-kanivu-200 bg-kanivu-50/60'"
                            class="flex min-h-60 w-full cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed p-6 text-center hover:border-kanivu-600 md:min-h-80">
                        <span class="rounded-2xl bg-white p-4 text-kanivu-700 shadow-sm">
                            <svg class="size-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="9.5" r="1.5"/><path stroke-linejoin="round" d="m3 17 5-4 3 3 5-6 5 6"/></svg>
                        </span>
                        <span class="text-sm font-bold" x-text="loading ? 'Loading photo…' : 'Drag and drop a photo here'"></span>
                        <span class="rounded-xl bg-kanivu-700 px-4 py-2.5 text-sm font-bold text-white">Choose image</span>
                        <span class="text-xs text-slate-500">JPG, PNG or WebP up to 20 MB<br>Large photos are resized automatically.</span>
                    </button>
                    <div x-show="ready" class="space-y-3">
                        <div class="flex h-64 items-center justify-center overflow-hidden rounded-xl bg-slate-900 md:h-72" :class="{ 'ring-4 ring-kanivu-400': dragging }">
                            <div class="relative" :class="cropping ? 'cursor-move touch-none outline-2 outline-white' : ''"
                                 @pointerdown="startPan($event)" @pointermove="pan($event)" @lostpointercapture="stopPan()"
                                 @keydown="nudge($event)" :tabindex="cropping ? 0 : -1" role="img" aria-label="Photo preview. In crop mode, drag or use the arrow keys to move the photo.">
                                <canvas x-ref="canvas" class="block max-h-64 max-w-full md:max-h-72"></canvas>
                                <div x-show="cropping" class="pointer-events-none absolute inset-0">
                                    <div class="absolute inset-x-1/3 inset-y-0 border-x border-white/60"></div>
                                    <div class="absolute inset-x-0 inset-y-1/3 border-y border-white/60"></div>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
                            <button type="button" @click="cropping = !cropping" :aria-expanded="cropping"
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-kanivu-100 px-3 py-2 text-kanivu-900 hover:bg-kanivu-200">
                                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 2v14a2 2 0 0 0 2 2h14M2 6h14a2 2 0 0 1 2 2v14"/></svg>
                                <span x-text="cropping ? 'Done cropping' : 'Crop & adjust'"></span>
                            </button>
                            <button type="button" @click="$refs.picker.click()" class="cursor-pointer text-kanivu-700 hover:underline">Replace image</button>
                            <span class="font-medium text-slate-500" x-text="dimensions"></span>
                        </div>
                        <div x-show="cropping" class="space-y-3 rounded-xl bg-slate-50 p-3 text-xs font-semibold">
                            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Crop shape">
                                <template x-for="shape in [['Original', 0], ['1:1', 1], ['4:3', 4/3], ['16:9', 16/9], ['4:5', 4/5]]" :key="shape[0]">
                                    <button type="button" @click="ratio = shape[1]; x = y = 0; draw()" x-text="shape[0]"
                                            :aria-pressed="ratio === shape[1]" :class="ratio === shape[1] ? 'bg-kanivu-700 text-white' : 'bg-white text-slate-700'"
                                            class="cursor-pointer rounded-lg px-2.5 py-2 shadow-xs"></button>
                                </template>
                            </div>
                            <label class="flex items-center gap-3">Zoom
                                <input type="range" min="1" max="5" step="0.01" value="1" :value="zoom" @input="zoom = Number($event.target.value); draw()" class="min-w-0 flex-1 accent-kanivu-700">
                                <span class="w-10 text-right tabular-nums" x-text="Math.round(zoom * 100) + '%'"></span>
                            </label>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="rotate()" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-2">Rotate 90°</button>
                                <button type="button" @click="mirror = !mirror; draw()" :aria-pressed="mirror" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-2">Flip</button>
                                <button type="button" @click="reset()" class="ml-auto cursor-pointer font-bold text-kanivu-700 hover:underline">Reset</button>
                            </div>
                            <p class="font-medium text-slate-600">Zoom in and drag to position the photo. Only the framed area will be saved.</p>
                        </div>
                    </div>
                </div>

                <fieldset x-show="!homeTarget" :disabled="!!homeTarget" class="space-y-4 text-xs font-bold text-slate-700">
                    <label class="block">Title *
                        <input type="text" name="title" required maxlength="160" placeholder="Give your photo a title" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium">
                    </label>
                    <label class="block">Category *
                        <select name="category" required class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium">
                            @foreach ($galleryCategories as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">Event date
                        <input type="date" name="event_date" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium">
                    </label>
                    <label class="block">Caption
                        <textarea name="caption" maxlength="500" rows="3" placeholder="Add a short description" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium"></textarea>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm">
                        <input type="checkbox" name="is_featured" value="1" class="size-4 accent-kanivu-700">Feature on home page
                    </label>
                </fieldset>
            </fieldset>
            <div class="sticky bottom-0 border-t border-slate-200 bg-white px-5 py-4">
                <p x-show="error" x-text="error" role="alert" class="mb-3 text-sm font-semibold text-rose-700"></p>
                <div class="flex justify-end gap-3 text-sm font-bold">
                    <button type="button" :disabled="busy" @click="$refs.dialog.close()" class="cursor-pointer rounded-xl border border-slate-200 px-4 py-2.5 hover:bg-slate-50">Cancel</button>
                    <button type="submit" :disabled="busy || loading" x-text="busy ? 'Saving…' : (homeTarget ? 'Use image' : (editing ? 'Save Changes' : 'Upload Image'))"
                            class="cursor-pointer rounded-xl bg-kanivu-700 px-5 py-2.5 text-white hover:bg-kanivu-900 disabled:opacity-50"></button>
                </div>
            </div>
        </form>
    </dialog>
@endcan
