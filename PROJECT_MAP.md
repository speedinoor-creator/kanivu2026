# PROJECT_MAP

## Overview
KANIVU Charitable Trust operations app: public site, sponsorship, resident medicine care, accounting, CMS, users, and QR portals. Laravel 13 / PHP 8.3.
Vite 8 + Tailwind CSS 4; Alpine.js 3 for Blade interactions.

## Layouts & Navigation
- Main admin layout: `resources/views/layouts/portal.blade.php`
- Left sidebar Blade: `resources/views/layouts/portal.blade.php` (inline `<aside>`/`<nav>`; no separate sidebar partial)
- Resident Care: heading `Resident Care`; links `Add Resident`, `Medicines & Residents` (`meds.index`) and `QR Meds Portal` (`qr.meds`)

## Key Modules & Routes
- Public Site: `/` + `/about`, `/services`, `/gallery`, `/contact` — `app/Http/Controllers/PublicSiteController.php`
- Food Sponsorship: `/admin/food`, `/qr/food`, `/food/*` — `app/Http/Controllers/FoodSponsorshipController.php`
- Food reminders include Tea & Snacks; weekly/monthly/yearly date-bounded schedules generate occurrence rows exclusively in `donor_reminders`.
- Each reminder row stores its due date, date range, meal slot, frequency, and recurrence selections; rows are bulk-inserted in chunks on save/update.
- Food Calendar bookings support single, weekly, monthly, yearly, and day-range modes using a start date and repeat count, saving one row per date.
- Sponsorship editing supports the same five count-based booking modes and persists each row's recurrence selections.
- Food sponsorship rows include a confirmed Delete action with a browser confirmation prompt and preserve the current month/filter view.
- Medicine/Resident Care: `/admin/meds`, `/qr/meds`, `/meds/*` — `app/Http/Controllers/MedicineController.php`
- Medicine schedules use one nullable `dosage` column per slot; Add Slot copies the previous slot's time, dosage, and food relation.
- Accounting: `/admin/accounting` — `app/Http/Controllers/AccountingController.php`
- Accounting is organized into three responsive tabs: `Ledger`, `Transactions`, and `Reports`.
- Monthly Collection sidebar section: dedicated `Manage & Approvals` and `Collection Entry` sub-menu items.
- Monthly Collection controller: `app/Http/Controllers/MonthlyCollectionController.php`.
- Monthly Collection routes: `/admin/monthly-collections/manage` (`monthly.manage`) and `/admin/monthly-collections/entry` (`monthly.entry`).
- Monthly Collection tables: `monthly_donors` stores recurring donors; `monthly_collections` stores unique monthly due/collection rows.
- Monthly permissions use independent `monthly-manage` and `monthly-entry` portal pages, backed by `view-*` / `manage-*` Gates; approved/verified collections may only be edited by `admin`.
- CMS: `/admin/cms` — `app/Http/Controllers/Admin/CmsController.php`
- Users: `/admin/users`, `/admin/roles` — `app/Http/Controllers/Admin/UserController.php`, `app/Http/Controllers/Admin/PortalRoleController.php`
- User assignment uses only `admin` and administrator-created `portal_roles`; `admin` retains full access.
- QR Portals: `/admin/qr-codes`, `/qr/food`, `/qr/meds` — `app/Http/Controllers/QrPortalController.php`, `app/Http/Controllers/FoodSponsorshipController.php`, `app/Http/Controllers/MedicineController.php`

## Resident Care Details
- Add Resident route: `POST /meds/residents` → `MedicineController::storeResident`
- Edit Resident route: `PUT /meds/residents/{resident}` → `MedicineController::updateResident`
- Blade: `resources/views/meds/index.blade.php` includes `resources/views/meds/forms.blade.php`; modal ID `add-resident`
- Open JS: Add mode resets before opening; `?open=add-resident` auto-opens and cleans the URL; validation errors also auto-open
- `?sort=newest` is used after a successful Add Resident redirect, and `open_resident` opens the resident details `<details>`.
- Resident applications support bilingual name, contact/address, category, livelihood, education, health/application/declaration details; uploaded photos use the public disk and appear in the directory.

## Deploy Notes
- Hostinger shared hosting deploys the repository into `public_html`.
- Root `.htaccess` forwards requests to `public/`.
- `public/build` is committed because the Hostinger server has no `npm`.
