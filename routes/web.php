<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoodSponsorshipController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\QrPortalController;
use Illuminate\Support\Facades\Route;

// Public 5-page website
Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');
Route::get('/about', [PublicSiteController::class, 'about'])->name('public.about');
Route::get('/services', [PublicSiteController::class, 'services'])->name('public.services');
Route::get('/gallery', [PublicSiteController::class, 'gallery'])->name('public.gallery');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
Route::post('/contact', [PublicSiteController::class, 'submitInquiry'])->name('public.inquiries.store');

// Authentication (username & password)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// QR Entry Routes (triggers auth -> intended redirect back here after login)
Route::middleware(['auth', 'role:admin,staff'])->group(function (): void {
    Route::get('/qr/food', [FoodSponsorshipController::class, 'qrPortal'])->name('qr.food');
});

Route::middleware(['auth', 'role:admin,caretaker'])->group(function (): void {
    Route::get('/qr/meds', [MedicineController::class, 'qrPortal'])->name('qr.meds');
});

// Authenticated Staff / Admin Portal
Route::middleware(['auth'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:admin,staff,caretaker')->group(function (): void {
        Route::get('/admin/qr-codes', [QrPortalController::class, 'codes'])->name('admin.qr-codes');
    });

    // Food Sponsorship & Donor Reminders
    Route::middleware('role:admin,staff')->group(function (): void {
        Route::get('/admin/food', [FoodSponsorshipController::class, 'index'])->name('food.index');
        Route::get('/admin/food/export', [FoodSponsorshipController::class, 'exportExcel'])->name('food.export');
        Route::get('/admin/food/print', [FoodSponsorshipController::class, 'printReport'])->name('food.print');
        Route::post('/food/sponsorships', [FoodSponsorshipController::class, 'store'])->name('food.sponsorships.store');
        Route::patch('/food/sponsorships/{sponsorship}/status', [FoodSponsorshipController::class, 'updateStatus'])->name('food.sponsorships.status');
        Route::delete('/food/sponsorships/{sponsorship}', [FoodSponsorshipController::class, 'destroy'])->name('food.sponsorships.destroy');
        Route::delete('/food/batches/{batchGroupId}', [FoodSponsorshipController::class, 'destroyBatch'])->name('food.batches.destroy');
        Route::patch('/food/reminders/{reminder}', [FoodSponsorshipController::class, 'updateReminderStatus'])->name('food.reminders.update');
        Route::post('/food/reminders/generate', [FoodSponsorshipController::class, 'generateRemindersNow'])->name('food.reminders.generate');
        Route::post('/food/standby', [FoodSponsorshipController::class, 'storeStandby'])->name('food.standby.store');
        Route::patch('/food/standby/{standbyDonor}/toggle', [FoodSponsorshipController::class, 'toggleStandby'])->name('food.standby.toggle');
        Route::patch('/food/standby/{standbyDonor}/called', [FoodSponsorshipController::class, 'markStandbyCalled'])->name('food.standby.called');
        Route::post('/food/standby/{standbyDonor}/assign', [FoodSponsorshipController::class, 'assignStandby'])->name('food.standby.assign');
        Route::delete('/food/standby/{standbyDonor}', [FoodSponsorshipController::class, 'destroyStandby'])->name('food.standby.destroy');
    });

    // Medicine Management System
    Route::middleware('role:admin,caretaker')->group(function (): void {
        Route::get('/admin/meds', [MedicineController::class, 'index'])->name('meds.index');
        Route::post('/meds/residents', [MedicineController::class, 'storeResident'])->name('meds.residents.store');
        Route::patch('/meds/residents/{resident}/toggle', [MedicineController::class, 'toggleResident'])->name('meds.residents.toggle');
        Route::post('/meds/schedules', [MedicineController::class, 'storeSchedule'])->name('meds.schedules.store');
        Route::put('/meds/schedules/{schedule}', [MedicineController::class, 'updateSchedule'])->name('meds.schedules.update');
        Route::delete('/meds/schedules/{schedule}', [MedicineController::class, 'destroySchedule'])->name('meds.schedules.destroy');
        Route::post('/meds/schedules/{schedule}/log', [MedicineController::class, 'logDose'])->name('meds.schedules.log');
    });

    // Ledger-Based Accounting & Audit Module
    Route::middleware('role:admin,accountant')->group(function (): void {
        Route::get('/admin/accounting', [AccountingController::class, 'index'])->name('accounting.index');
        Route::post('/admin/accounting/ledgers', [AccountingController::class, 'storeLedger'])->name('accounting.ledgers.store');
        Route::post('/admin/accounting/transactions', [AccountingController::class, 'storeTransaction'])->name('accounting.transactions.store');
        Route::delete('/admin/accounting/transactions/{transaction}', [AccountingController::class, 'destroyTransaction'])->name('accounting.transactions.destroy');
        Route::get('/admin/accounting/export', [AccountingController::class, 'exportCsv'])->name('accounting.export');
        Route::get('/admin/accounting/print', [AccountingController::class, 'printStatement'])->name('accounting.print');
    });

    // Website CMS & Inquiries
    Route::middleware('role:admin,staff')->group(function (): void {
        Route::get('/admin/cms', [CmsController::class, 'index'])->name('admin.cms.index');
        Route::put('/admin/cms/pages/{page}', [CmsController::class, 'updatePage'])->name('admin.cms.pages.update');
        Route::patch('/admin/cms/home/{section}', [CmsController::class, 'updateHomeSection'])->name('admin.cms.home.update');
        Route::post('/admin/cms/announcements', [CmsController::class, 'storeAnnouncement'])->name('admin.cms.announcements.store');
        Route::patch('/admin/cms/announcements/{announcement}', [CmsController::class, 'storeAnnouncement'])->name('admin.cms.announcements.update');
        Route::patch('/admin/cms/announcements/{announcement}/toggle', [CmsController::class, 'toggleAnnouncement'])->name('admin.cms.announcements.toggle');
        Route::delete('/admin/cms/announcements/{announcement}', [CmsController::class, 'destroyAnnouncement'])->name('admin.cms.announcements.destroy');
        Route::post('/admin/cms/gallery', [CmsController::class, 'storeGalleryItem'])->name('admin.cms.gallery.store');
        Route::patch('/admin/cms/gallery/{galleryItem}', [CmsController::class, 'updateGalleryItem'])->name('admin.cms.gallery.update');
        Route::delete('/admin/cms/gallery/{galleryItem}', [CmsController::class, 'destroyGalleryItem'])->name('admin.cms.gallery.destroy');
        Route::patch('/admin/cms/inquiries/{inquiry}', [CmsController::class, 'updateInquiry'])->name('admin.cms.inquiries.update');
    });

    // Admin-only User & Role Management
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('/admin/users/{editing}/edit', [UserController::class, 'index'])->name('admin.users.edit');
        Route::patch('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::patch('/admin/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('admin.users.toggle');
    });
});
