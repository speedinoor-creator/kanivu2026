<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\GalleryItem;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('username', 'admin')->first();

        $pages = [
            [
                'slug' => 'home',
                'title' => 'Ente Veedu Kanivu — A Home of Dignity, Care & Compassion',
                'subtitle' => 'എന്റെ വീട് കനിവ് • Kanivu Charitable Trust, Kunnamkulam offers shelter, daily Annadanam, medical care, and heartfelt companionship to the elderly and needy.',
                'hero_badge' => 'Kunnamkulam • Thrissur, Kerala',
                'body' => "At Ente Veedu Kanivu (എന്റെ വീട് കനിവ്), every resident is welcomed not as a beneficiary, but as family.\n\nFounded in Kunnamkulam with the support of compassionate well-wishers, Kanivu Charitable Trust provides safe residential shelter, nutritious daily meals, regular medical attention, and emotional warmth for elders and destitute individuals who have nowhere else to turn.\n\nThrough transparent stewardship, QR-enabled daily meal sponsorships, round-the-clock medicine monitoring, and audited community donations, every rupee entrusted to Kanivu reaches those who need it most.",
                'meta_description' => 'Kanivu Charitable Trust (Ente Veedu Kanivu), Kunnamkulam — residential elder care, daily food sponsorship, and transparent community charity.',
                'cta_label' => 'Sponsor a Meal',
                'cta_url' => '/contact',
                'extra_data' => [
                    'malayalam_title' => 'എന്റെ വീട് കനിവ്',
                    'stats' => [
                        ['label' => 'Meals Served Yearly', 'value' => '45,000+'],
                        ['label' => 'Active Residents', 'value' => '38'],
                        ['label' => 'Medical Checkups', 'value' => '24/7 Care'],
                        ['label' => 'Audit Transparency', 'value' => '100%'],
                    ],
                ],
                'is_published' => true,
            ],
            [
                'slug' => 'about',
                'title' => 'About Kanivu Charitable Trust',
                'subtitle' => 'Built by the community in Kunnamkulam to ensure no elder or vulnerable person spends their twilight years alone or hungry.',
                'hero_badge' => 'Our Mission & Values',
                'body' => "Kanivu Charitable Trust (കനിവ് ചാരിറ്റബിൾ ട്രസ്റ്റ് കുന്നംകുളം) was established to create 'Ente Veedu Kanivu' — literally 'My Home, Compassion'.\n\nOur Philosophy\nWe believe care goes far beyond food and a roof. Our trained caretakers, visiting doctors, and volunteers build a serene home filled with dignity, festival celebrations, morning prayers, and personal attention.\n\nGovernance & Accountability\nEvery food sponsorship, medical expense, and general donation is logged in our ledger-based accounting system with voucher numbers and payment references ready for statutory and CA audit.",
                'meta_description' => 'Learn about Kanivu Charitable Trust Kunnamkulam, our vision for Ente Veedu Kanivu, trustees, and transparent governance.',
                'cta_label' => 'Explore Our Services',
                'cta_url' => '/services',
                'extra_data' => [
                    'vision' => 'A compassionate society where every abandoned or elderly person lives with security, healthcare, and love.',
                    'mission' => 'Provide holistic residential care, daily Annadanam, timely medical support, and community-driven seva with complete financial transparency.',
                    'reg_no' => 'Trust Reg. No: KKM/CT/2021/108 (80G Compliant Framework)',
                ],
                'is_published' => true,
            ],
            [
                'slug' => 'services',
                'title' => 'Services & Daily Activities',
                'subtitle' => 'Holistic care combining shelter, nutritious food, structured medicine administration, and community celebration.',
                'hero_badge' => 'Care Programs',
                'body' => "Our core programs operate every single day of the year:\n\n1. Residential Shelter & Elder Care\nClean, well-ventilated rooms, dedicated caretakers, hygiene support, and gentle companionship for residents.\n\n2. Daily Annadanam (Food Sponsorship)\nThree wholesome Kerala meals and evening tea served daily. Families can sponsor Breakfast, Lunch, Dinner, or a Full Day to mark birthdays, anniversaries, or cherished memorials.\n\n3. Scheduled Medicine & Medical Care\nTime-monitored medicine administration with food-relation tracking (before/after food), allergy safeguards, and periodic physician visits.\n\n4. Palliative & Community Outreach\nSupport for nearby needy families with essential groceries, medical aid, and compassionate home visits.",
                'meta_description' => 'Discover elder care, daily Annadanam food sponsorship, medicine monitoring, and palliative care at Kanivu Charitable Trust.',
                'cta_label' => 'Contact Us to Support',
                'cta_url' => '/contact',
                'extra_data' => [
                    'meal_tariffs' => [
                        ['meal' => 'Breakfast (പ്രഭാതഭക്ഷണം)', 'amount' => '₹1,500'],
                        ['meal' => 'Lunch / Sadya (ഉച്ചഭക്ഷണം)', 'amount' => '₹3,000'],
                        ['meal' => 'Dinner (അത്താഴം)', 'amount' => '₹2,000'],
                        ['meal' => 'Full Day Annadanam', 'amount' => '₹6,000'],
                    ],
                ],
                'is_published' => true,
            ],
            [
                'slug' => 'gallery',
                'title' => 'Gallery & Community Events',
                'subtitle' => 'Moments of joy, festival celebrations, medical camps, and Annadanam gatherings at Ente Veedu Kanivu.',
                'hero_badge' => 'Life at Ente Veedu',
                'body' => 'Browse moments from our campus in Kunnamkulam — Onam Sadya celebrations, donor-sponsored feasts, health checkup camps, and everyday smiles shared by our residents and volunteers.',
                'meta_description' => 'Photos and highlights from events, Annadanam, and medical camps at Ente Veedu Kanivu, Kunnamkulam.',
                'cta_label' => 'Join an Event',
                'cta_url' => '/contact',
                'extra_data' => null,
                'is_published' => true,
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact & Donation Details',
                'subtitle' => 'Reach out to sponsor a day’s meal, volunteer your time, refer someone in need, or contribute to our mission.',
                'hero_badge' => 'Kunnamkulam Campus',
                'body' => "We welcome visitors, well-wishers, and families who wish to celebrate their special occasions with our residents.\n\nVisiting Hours: 9:30 AM to 5:30 PM (All Days)\nLocation: Near Vadakkekad Road, Kunnamkulam, Thrissur District, Kerala - 680503.",
                'meta_description' => 'Contact Kanivu Charitable Trust Kunnamkulam — address, phone, bank donation details, UPI, and inquiry form.',
                'cta_label' => null,
                'cta_url' => null,
                'extra_data' => [
                    'address' => 'Ente Veedu Kanivu, Kunnamkulam, Thrissur, Kerala - 680503',
                    'phone' => '+91 94470 11001 / +91 4885 224510',
                    'email' => 'care@kanivutrust.org',
                    'bank_name' => 'State Bank of India, Kunnamkulam Branch',
                    'account_name' => 'KANIVU CHARITABLE TRUST',
                    'account_number' => '40912856734',
                    'ifsc' => 'SBIN0008612',
                    'upi_id' => 'kanivutrust@sbi',
                ],
                'is_published' => true,
            ],
        ];

        foreach ($pages as $page) {
            Page::updateOrCreate(
                ['slug' => $page['slug']],
                array_merge($page, ['updated_by' => $admin?->id])
            );
        }

        $announcements = [
            [
                'title' => 'Monthly Medical & Geriatric Checkup Camp — Every First Saturday',
                'summary' => 'Specialist physicians and nursing volunteers from Thrissur conduct comprehensive blood sugar, BP, and eye screenings for all residents at Ente Veedu Kanivu.',
                'published_at' => today()->subDays(5),
                'expires_at' => today()->addMonths(2),
                'is_pinned' => true,
                'is_active' => true,
            ],
            [
                'title' => 'Annadanam Bookings Open for Upcoming Month',
                'summary' => 'Families wishing to sponsor Breakfast, Lunch, Dinner, or Full Day meals for birthdays or memorials may contact the office or scan the dining QR.',
                'published_at' => today()->subDays(2),
                'expires_at' => today()->addMonth(),
                'is_pinned' => false,
                'is_active' => true,
            ],
            [
                'title' => 'Annual Audit & Donor Appreciation Meet',
                'summary' => 'Our yearly statement of accounts and donor gratitude gathering will be held at the Kunnamkulam campus hall.',
                'published_at' => today(),
                'expires_at' => today()->addDays(45),
                'is_pinned' => false,
                'is_active' => true,
            ],
        ];

        foreach ($announcements as $item) {
            Announcement::updateOrCreate(
                ['title' => $item['title']],
                array_merge($item, ['created_by' => $admin?->id])
            );
        }

        $galleryItems = [
            [
                'title' => 'Annadanam Community Feast',
                'caption' => 'Warm nutritious meals, dates, and seasonal fruits prepared with love by our kitchen team and volunteers in Kunnamkulam.',
                'category' => 'food_seva',
                'event_date' => today()->subDays(14),
                'image_path' => 'images/theme/food-seva.jpg',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Quarterly Health & Wellness Camp',
                'caption' => 'Visiting doctors and nurses reviewing prescriptions, blood pressure, and vitals with our caretaking team.',
                'category' => 'medical_camp',
                'event_date' => today()->subDays(10),
                'image_path' => 'images/theme/medical-care.jpg',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'Ente Veedu Courtyard & Garden',
                'caption' => 'Peaceful shaded veranda surrounded by Kerala greenery where residents gather for morning tea and conversation.',
                'category' => 'campus',
                'event_date' => today()->subDays(8),
                'image_path' => 'images/theme/campus-home.jpg',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'title' => 'Caregiver Warmth & Companionship',
                'caption' => 'Compassionate round-the-clock care ensuring every elder feels valued, safe, and part of one loving family.',
                'category' => 'campus',
                'event_date' => today()->subDays(6),
                'image_path' => 'images/theme/hero-kanivu.jpg',
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'title' => 'Dignified Elder Support',
                'caption' => 'Dedicated caretakers providing attentive daily support and companionship in bright, serene rooms.',
                'category' => 'community',
                'event_date' => today()->subDays(5),
                'image_path' => 'images/theme/impact-care.jpg',
                'is_featured' => false,
                'sort_order' => 5,
            ],
            [
                'title' => 'Community Volunteer Visits',
                'caption' => 'Youth volunteers and compassionate well-wishers sharing fruit baskets, provisions, and warm smiles with residents.',
                'category' => 'community',
                'event_date' => today()->subDays(4),
                'image_path' => 'images/theme/community-visit.jpg',
                'is_featured' => false,
                'sort_order' => 6,
            ],
            [
                'title' => 'Evening Tea & Fellowship Gathering',
                'caption' => 'Sharing evening tea, traditional snacks, and heartwarming stories together at Ente Veedu Kanivu.',
                'category' => 'event',
                'event_date' => today()->subDays(2),
                'image_path' => 'images/theme/fellowship-tea.jpg',
                'is_featured' => false,
                'sort_order' => 7,
            ],
        ];

        GalleryItem::where('image_path', 'images/gallery/celebration.svg')->delete();

        foreach ($galleryItems as $gallery) {
            GalleryItem::updateOrCreate(
                ['title' => $gallery['title']],
                array_merge($gallery, ['uploaded_by' => $admin?->id])
            );
        }

        Inquiry::firstOrCreate(
            ['email' => 'arun.kkm@example.com', 'subject' => 'Full-day meal sponsorship for mother’s birthday'],
            [
                'name' => 'Arun Menon',
                'phone' => '+91 98460 55412',
                'inquiry_type' => 'food_sponsorship',
                'message' => 'We would like to sponsor a full day of meals next Saturday in honor of my mother’s 75th birthday. Please share available slots.',
                'status' => 'new',
            ]
        );

        Inquiry::firstOrCreate(
            ['email' => 'lakshmi.vol@example.com', 'subject' => 'Weekend volunteer inquiry'],
            [
                'name' => 'Lakshmi Priya',
                'phone' => '+91 97450 22310',
                'inquiry_type' => 'volunteer',
                'message' => 'I am a nursing student in Thrissur and would like to volunteer on Sundays to assist residents.',
                'status' => 'in_review',
                'admin_notes' => 'Scheduled a phone call with senior caretaker.',
                'handled_by' => $admin?->id,
                'handled_at' => now()->subDay(),
            ]
        );
    }
}

