<?php

namespace App\Models;

use Database\Factories\PortalRoleFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PortalRole extends Model
{
    /** @use HasFactory<PortalRoleFactory> */
    use HasFactory, HasUlids;

    public const PAGES = [
        'dashboard' => ['label' => 'Dashboard', 'route' => 'dashboard'],
        'food' => ['label' => 'Food & Reminders', 'route' => 'food.index'],
        'qr-food' => ['label' => 'QR Food Portal', 'route' => 'qr.food'],
        'meds' => ['label' => 'Medicines & Residents', 'route' => 'meds.index'],
        'qr-meds' => ['label' => 'QR Meds Portal', 'route' => 'qr.meds'],
        'accounting' => ['label' => 'Accounting & Audit', 'route' => 'accounting.index'],
        'monthly-manage' => ['label' => 'Monthly Collection - Manage & Approvals', 'route' => 'monthly.manage'],
        'monthly-entry' => ['label' => 'Monthly Collection - Collection Entry', 'route' => 'monthly.entry'],
        'cms' => ['label' => 'Website CMS', 'route' => 'admin.cms.index'],
        'qr-codes' => ['label' => 'QR Posters', 'route' => 'admin.qr-codes'],
    ];

    protected $fillable = ['name', 'permissions'];

    public static function isReady(): bool
    {
        return Schema::hasTable('portal_roles') && Schema::hasColumn('users', 'additional_roles');
    }

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}
