<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\PortalRoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoodSponsorshipController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MonthlyCollectionController;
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

// Authenticated Staff / Admin Portal
Route::middleware(['auth', 'role'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->can('view-dashboard')->name('dashboard');
    Route::get('/admin/qr-codes', [QrPortalController::class, 'codes'])->can('view-qr-codes')->name('admin.qr-codes');

    Route::get('/qr/food', [FoodSponsorshipController::class, 'qrPortal'])->can('view-qr-food')->name('qr.food');
    Route::middleware('can:manage-qr-food')->group(function (): void {
        Route::post('/qr/food/sponsorships', [FoodSponsorshipController::class, 'store'])->name('qr.food.sponsorships.store');
        Route::patch('/qr/food/reminders/{reminder}', [FoodSponsorshipController::class, 'updateReminderStatus'])->name('qr.food.reminders.update');
        Route::post('/qr/food/standby/{standbyDonor}/assign', [FoodSponsorshipController::class, 'assignStandby'])->name('qr.food.standby.assign');
    });

    Route::get('/qr/meds', [MedicineController::class, 'qrPortal'])->can('view-qr-meds')->name('qr.meds');
    Route::middleware('can:manage-qr-meds')->group(function (): void {
        Route::post('/qr/meds/schedules', [MedicineController::class, 'storeSchedule'])->name('qr.meds.schedules.store');
        Route::post('/qr/meds/schedules/{schedule}/log', [MedicineController::class, 'logDose'])->name('qr.meds.schedules.log');
    });

    // Food Sponsorship & Donor Reminders
    Route::get('/admin/food', [FoodSponsorshipController::class, 'index'])->can('view-food')->name('food.index');
    Route::get('/admin/food/export', [FoodSponsorshipController::class, 'exportExcel'])->can('view-food')->name('food.export');
    Route::get('/admin/food/print', [FoodSponsorshipController::class, 'printReport'])->can('view-food')->name('food.print');
    Route::middleware('can:manage-food')->group(function (): void {
        Route::post('/food/sponsorships', [FoodSponsorshipController::class, 'store'])->name('food.sponsorships.store');
        Route::get('/admin/food/sponsorships/{sponsorship}/edit', [FoodSponsorshipController::class, 'edit'])->name('food.sponsorships.edit');
        Route::patch('/food/sponsorships/{sponsorship}', [FoodSponsorshipController::class, 'update'])->name('food.sponsorships.update');
        Route::patch('/food/sponsorships/{sponsorship}/status', [FoodSponsorshipController::class, 'updateStatus'])->name('food.sponsorships.status');
        Route::delete('/food/sponsorships/{sponsorship}', [FoodSponsorshipController::class, 'destroy'])->name('food.sponsorships.destroy');
        Route::delete('/food/batches/{batchGroupId}', [FoodSponsorshipController::class, 'destroyBatch'])->name('food.batches.destroy');
        Route::patch('/food/reminders/{reminder}', [FoodSponsorshipController::class, 'updateReminderStatus'])->name('food.reminders.update');
        Route::post('/food/standby', [FoodSponsorshipController::class, 'storeStandby'])->name('food.standby.store');
        Route::get('/admin/food/standby/{standbyDonor}/edit', [FoodSponsorshipController::class, 'editStandby'])->name('food.standby.edit');
        Route::patch('/food/standby/{standbyDonor}', [FoodSponsorshipController::class, 'updateStandby'])->name('food.standby.update');
        Route::patch('/food/standby/{standbyDonor}/toggle', [FoodSponsorshipController::class, 'toggleStandby'])->name('food.standby.toggle');
        Route::patch('/food/standby/{standbyDonor}/called', [FoodSponsorshipController::class, 'markStandbyCalled'])->name('food.standby.called');
        Route::post('/food/standby/{standbyDonor}/assign', [FoodSponsorshipController::class, 'assignStandby'])->name('food.standby.assign');
        Route::delete('/food/standby/{standbyDonor}', [FoodSponsorshipController::class, 'destroyStandby'])->name('food.standby.destroy');
    });

    // Medicine Management System
    Route::get('/admin/meds', [MedicineController::class, 'index'])->can('view-meds')->name('meds.index');
    Route::middleware('can:manage-meds')->group(function (): void {
        Route::post('/meds/residents', [MedicineController::class, 'storeResident'])->name('meds.residents.store');
        Route::put('/meds/residents/{resident}', [MedicineController::class, 'updateResident'])->name('meds.residents.update');
        Route::patch('/meds/residents/{resident}/toggle', [MedicineController::class, 'toggleResident'])->name('meds.residents.toggle');
        Route::post('/meds/schedules', [MedicineController::class, 'storeSchedule'])->name('meds.schedules.store');
        Route::put('/meds/schedules/{schedule}', [MedicineController::class, 'updateSchedule'])->name('meds.schedules.update');
        Route::delete('/meds/schedules/{schedule}', [MedicineController::class, 'destroySchedule'])->name('meds.schedules.destroy');
        Route::post('/meds/schedules/{schedule}/log', [MedicineController::class, 'logDose'])->name('meds.schedules.log');
    });

    // Ledger-Based Accounting & Audit Module
    Route::get('/admin/accounting', [AccountingController::class, 'index'])->can('view-accounting')->name('accounting.index');
    Route::get('/admin/accounting/export', [AccountingController::class, 'exportCsv'])->can('view-accounting')->name('accounting.export');
    Route::get('/admin/accounting/print', [AccountingController::class, 'printStatement'])->can('view-accounting')->name('accounting.print');
    Route::middleware('can:manage-accounting')->group(function (): void {
        Route::post('/admin/accounting/ledgers', [AccountingController::class, 'storeLedger'])->name('accounting.ledgers.store');
        Route::post('/admin/accounting/transactions', [AccountingController::class, 'storeTransaction'])->name('accounting.transactions.store');
        Route::delete('/admin/accounting/transactions/{transaction}', [AccountingController::class, 'destroyTransaction'])->name('accounting.transactions.destroy');
    });

    Route::get('/admin/monthly-collections/manage', [MonthlyCollectionController::class, 'manage'])
        ->can('view-monthly-manage')
        ->name('monthly.manage');
    Route::get('/admin/monthly-collections/entry', [MonthlyCollectionController::class, 'entry'])
        ->can('view-monthly-entry')
        ->name('monthly.entry');
    Route::middleware('can:manage-monthly-manage')->group(function (): void {
        Route::post('/admin/monthly-collections/donors', [MonthlyCollectionController::class, 'storeDonor'])->name('monthly.donors.store');
        Route::patch('/admin/monthly-collections/donors/{donor}', [MonthlyCollectionController::class, 'updateDonor'])->name('monthly.donors.update');
        Route::post('/admin/monthly-collections/{collection}/verify', [MonthlyCollectionController::class, 'verify'])->name('monthly.collections.verify');
    });
    Route::middleware('can:manage-monthly-entry')->group(function (): void {
        Route::post('/admin/monthly-collections/{collection}/save', [MonthlyCollectionController::class, 'saveCollection'])->name('monthly.collections.save');
    });

    // Website CMS & Inquiries
    Route::get('/admin/cms', [CmsController::class, 'index'])->can('view-cms')->name('admin.cms.index');
    Route::middleware('can:manage-cms')->group(function (): void {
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
    Route::middleware('can:manage-users')->group(function (): void {
        Route::get('/admin/roles', [PortalRoleController::class, 'index'])->name('admin.roles.index');
        Route::post('/admin/roles/setup', [PortalRoleController::class, 'setup'])->middleware('throttle:5,1')->name('admin.roles.setup');
        Route::post('/admin/roles', [PortalRoleController::class, 'store'])->name('admin.roles.store');
        Route::get('/admin/roles/{role}/edit', [PortalRoleController::class, 'index'])->name('admin.roles.edit');
        Route::patch('/admin/roles/{role}', [PortalRoleController::class, 'update'])->name('admin.roles.update');
        Route::delete('/admin/roles/{role}', [PortalRoleController::class, 'destroy'])->name('admin.roles.destroy');

        Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('/admin/users/{editing}/edit', [UserController::class, 'index'])->name('admin.users.edit');
        Route::patch('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::patch('/admin/users/{user}/toggle', [UserController::class, 'toggleActive'])->name('admin.users.toggle');
    });
});
