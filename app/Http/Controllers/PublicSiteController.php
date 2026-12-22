<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\FoodSponsorship;
use App\Models\GalleryItem;
use App\Models\Inquiry;
use App\Models\Page;
use App\Support\HomeContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        $page = Page::published()->where('slug', 'home')->firstOrFail();
        $announcements = Announcement::active()->ordered()->take(4)->get();
        $featuredGallery = GalleryItem::featured()->ordered()->take(3)->get();
        $todaysSponsorships = FoodSponsorship::active()->forDate(today())->orderBy('meal_type')->get();

        $home = HomeContent::values($page);

        return view('public.home', compact('page', 'home', 'announcements', 'featuredGallery', 'todaysSponsorships'));
    }

    public function about(): View
    {
        $page = Page::published()->where('slug', 'about')->firstOrFail();

        return view('public.about', compact('page'));
    }

    public function services(): View
    {
        $page = Page::published()->where('slug', 'services')->firstOrFail();

        return view('public.services', compact('page'));
    }

    public function gallery(Request $request): View
    {
        $page = Page::published()->where('slug', 'gallery')->firstOrFail();
        $category = $request->query('category');

        $itemsQuery = GalleryItem::query()->ordered();
        if ($category && array_key_exists($category, GalleryItem::CATEGORIES)) {
            $itemsQuery->where('category', $category);
        }

        $items = $itemsQuery->get();
        $categories = GalleryItem::CATEGORIES;

        return view('public.gallery', compact('page', 'items', 'categories', 'category'));
    }

    public function contact(): View
    {
        $page = Page::published()->where('slug', 'contact')->firstOrFail();
        $inquiryTypes = Inquiry::TYPES;

        return view('public.contact', compact('page', 'inquiryTypes'));
    }

    public function submitInquiry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:160'],
            'inquiry_type' => ['required', 'in:'.implode(',', array_keys(Inquiry::TYPES))],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:2500'],
        ]);

        Inquiry::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'inquiry_type' => $validated['inquiry_type'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'new',
        ]);

        return redirect()
            ->route('public.contact')
            ->with('status', 'Thank you for reaching out to Kanivu Charitable Trust. Our team will respond shortly.');
    }
}
