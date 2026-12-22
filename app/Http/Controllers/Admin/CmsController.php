<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GalleryItemRequest;
use App\Http\Requests\Admin\HomeSectionRequest;
use App\Models\Announcement;
use App\Models\GalleryItem;
use App\Models\Inquiry;
use App\Models\Page;
use App\Support\HomeContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CmsController extends Controller
{
    public function index(Request $request): View
    {
        $pages = Page::orderBy('id')->get();
        $announcements = Announcement::ordered()->get();

        return view('admin.cms.index', [
            'pages' => $pages,
            'sections' => HomeContent::SECTIONS,
            'home' => HomeContent::values($pages->firstWhere('slug', 'home')),
            'announcements' => $announcements,
            'editingNews' => $announcements->find($request->integer('edit')),
            'galleryItems' => GalleryItem::ordered()->get(),
            'inquiries' => Inquiry::orderByRaw("CASE status WHEN 'new' THEN 1 WHEN 'in_review' THEN 2 WHEN 'resolved' THEN 3 ELSE 4 END")
                ->orderByDesc('created_at')
                ->get(),
            'galleryCategories' => GalleryItem::CATEGORIES,
            'galleryUploadLimit' => min(4096 * 1024, UploadedFile::getMaxFilesize()),
            'inquiryStatuses' => Inquiry::STATUSES,
        ]);
    }

    public function updatePage(Request $request, Page $page): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'hero_badge' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'is_published' => ['nullable', 'boolean'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'ifsc' => ['nullable', 'string', 'max:30'],
            'upi_id' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'max:160'],
        ]);

        $extraData = $page->extra_data ?? [];
        if ($page->slug === 'contact') {
            foreach (['address', 'phone', 'email', 'bank_name', 'account_name', 'account_number', 'ifsc', 'upi_id'] as $key) {
                if (array_key_exists($key, $validated)) {
                    $extraData[$key] = $validated[$key];
                }
            }
        }

        $page->update([
            'title' => $validated['title'],
            'subtitle' => $page->slug === 'home' ? $page->subtitle : ($validated['subtitle'] ?? null),
            'hero_badge' => $page->slug === 'home' ? $page->hero_badge : ($validated['hero_badge'] ?? null),
            'body' => $validated['body'],
            'meta_description' => $validated['meta_description'] ?? null,
            'cta_label' => $page->slug === 'home' ? $page->cta_label : ($validated['cta_label'] ?? null),
            'cta_url' => $page->slug === 'home' ? $page->cta_url : ($validated['cta_url'] ?? null),
            'extra_data' => $extraData,
            'is_published' => $request->boolean('is_published', true),
            'updated_by' => $request->user()?->id,
        ]);

        return back()->with('status', "Page '{$page->title}' updated.");
    }

    public function updateHomeSection(HomeSectionRequest $request, string $section): JsonResponse
    {
        $changes = [];
        $uploads = [];
        $obsolete = [];

        try {
            foreach (HomeContent::SECTIONS[$section]['fields'] as $key => $default) {
                if (str_ends_with($key, '_image')) {
                    if ($request->hasFile($key)) {
                        $path = $request->file($key)->store('home', 'public');
                        if (! $path) {
                            throw ValidationException::withMessages([$key => 'Could not save this image. Please try again.']);
                        }
                        $uploads[] = $path;
                        $changes[$key] = 'storage/'.$path;
                    } elseif ($request->boolean('restore_'.$key)) {
                        $changes[$key] = $default;
                    }
                } elseif ($request->has($key)) {
                    $changes[$key] = (string) $request->validated($key);
                }
            }

            DB::transaction(function () use ($request, $section, $changes, &$obsolete): void {
                $page = Page::where('slug', 'home')->lockForUpdate()->firstOrFail();
                $data = $page->extra_data ?? [];
                foreach ($changes as $key => $value) {
                    $previous = $data['sections'][$section][$key] ?? '';
                    if (str_ends_with($key, '_image') && str_starts_with($previous, 'storage/home/') && $previous !== $value) {
                        $obsolete[] = substr($previous, strlen('storage/'));
                    }
                    $data['sections'][$section][$key] = $value;
                }
                $page->update(['extra_data' => $data, 'updated_by' => $request->user()->id]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($uploads);
            throw $exception;
        }

        Storage::disk('public')->delete($obsolete);

        $images = [];
        foreach ($changes as $key => $value) {
            if (str_ends_with($key, '_image') && $value !== '') {
                $images[$key] = asset($value);
            }
        }

        return response()->json(['message' => 'Section saved.', 'images' => $images]);
    }

    public function storeAnnouncement(Request $request, ?Announcement $announcement = null): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:1500'],
            'published_at' => ['required', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:published_at'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $announcement ??= new Announcement(['is_active' => true, 'created_by' => $request->user()->id]);
        $announcement->fill([
            'title' => $validated['title'],
            'summary' => $validated['summary'],
            'published_at' => $validated['published_at'],
            'expires_at' => $validated['expires_at'] ?? null,
            'is_pinned' => $request->boolean('is_pinned'),
        ])->save();

        return to_route('admin.cms.index', ['tab' => 'announcements'])
            ->with('status', $announcement->wasRecentlyCreated ? 'Announcement published.' : 'Announcement updated.');
    }

    public function toggleAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);

        return back()->with('status', 'Announcement visibility updated.');
    }

    public function destroyAnnouncement(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('status', 'Announcement deleted.');
    }

    public function storeGalleryItem(GalleryItemRequest $request): JsonResponse|RedirectResponse
    {
        $item = new GalleryItem;
        $item->sort_order = (GalleryItem::max('sort_order') ?? 0) + 1;

        return $this->saveGalleryItem($request, $item);
    }

    public function updateGalleryItem(GalleryItemRequest $request, GalleryItem $galleryItem): JsonResponse|RedirectResponse
    {
        return $this->saveGalleryItem($request, $galleryItem);
    }

    private function saveGalleryItem(GalleryItemRequest $request, GalleryItem $item): JsonResponse|RedirectResponse
    {
        $oldPath = $item->image_path;
        $item->fill($request->safe()->only(['title', 'caption', 'category', 'event_date']));
        $item->is_featured = $request->boolean('is_featured');

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('gallery', 'public');
            if (! $path) {
                throw ValidationException::withMessages(['image' => 'The image could not be saved. Please try again.']);
            }

            $item->image_path = $path;
            $item->uploaded_by = $request->user()->id;
        }

        try {
            $item->saveOrFail();
        } catch (Throwable $exception) {
            if (isset($path)) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        if ($oldPath && $oldPath !== $item->image_path) {
            $this->deleteUnusedUpload($oldPath);
        }

        $request->session()->flash('status', $item->wasRecentlyCreated ? 'Gallery photo uploaded.' : 'Gallery photo updated.');
        $url = route('admin.cms.index', ['tab' => 'gallery']);

        return $request->expectsJson() ? response()->json(['redirect' => $url]) : redirect($url);
    }

    public function destroyGalleryItem(GalleryItem $galleryItem): RedirectResponse
    {
        $galleryItem->delete();
        $this->deleteUnusedUpload($galleryItem->image_path);

        return to_route('admin.cms.index', ['tab' => 'gallery'])->with('status', 'Gallery photo removed.');
    }

    private function deleteUnusedUpload(string $path): void
    {
        if (str_starts_with($path, 'gallery/') && ! GalleryItem::where('image_path', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }

    public function updateInquiry(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(Inquiry::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $inquiry->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'handled_by' => $request->user()?->id,
            'handled_at' => now(),
        ]);

        return back()->with('status', 'Inquiry status updated.');
    }
}
