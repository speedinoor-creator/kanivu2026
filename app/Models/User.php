<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF = 'staff';

    public const ROLE_CARETAKER = 'caretaker';

    public const ROLE_ACCOUNTANT = 'accountant';

    public const ROLES = [
        self::ROLE_ADMIN => 'Administrator',
        self::ROLE_STAFF => 'Trust Staff',
        self::ROLE_CARETAKER => 'Caretaker',
        self::ROLE_ACCOUNTANT => 'Accountant',
    ];

    public const DEFAULT_PAGES = [
        self::ROLE_STAFF => ['dashboard', 'food', 'qr-food', 'cms', 'qr-codes'],
        self::ROLE_CARETAKER => ['dashboard', 'meds', 'qr-meds', 'qr-codes'],
        self::ROLE_ACCOUNTANT => ['dashboard', 'accounting'],
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'additional_roles' => 'array',
        ];
    }

    /** @return list<string> */
    public function roleKeys(): array
    {
        return [$this->role, ...($this->additional_roles ?? [])];
    }

    /** @param non-empty-list<string> $roles */
    public function assignRoles(array $roles): void
    {
        if (! in_array($this->role, $roles, true)) {
            $this->role = $roles[0];
        }

        $this->additional_roles = array_values(array_diff($roles, [$this->role]));
    }

    public function hasRole(string|array $roles): bool
    {
        return array_intersect($this->roleKeys(), (array) $roles) !== [];
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function roleLabel(): string
    {
        $labels = self::ROLES;
        foreach ($this->customRoles() as $role) {
            $labels[$role->id] = $role->name;
        }

        return implode(', ', array_map(fn (string $key): string => $labels[$key] ?? 'Unknown role', $this->roleKeys()));
    }

    /** @return list<PortalRole> */
    private function customRoles(): array
    {
        $ids = array_diff($this->roleKeys(), array_keys(self::ROLES));

        return $ids === [] ? [] : once(fn (): array => PortalRole::isReady()
            ? PortalRole::whereKey($ids)->get()->all()
            : []);
    }

    public function pageAccess(string $page): ?string
    {
        if (! $this->is_active || ! isset(PortalRole::PAGES[$page])) {
            return null;
        }

        if ($this->isAdmin()) {
            return 'full';
        }

        foreach ($this->roleKeys() as $key) {
            if (in_array($page, self::DEFAULT_PAGES[$key] ?? [], true)) {
                return 'full';
            }
        }

        $access = null;
        foreach ($this->customRoles() as $role) {
            $level = $role->permissions[$page] ?? null;
            if ($level === 'full') {
                return 'full';
            }
            if ($level === 'read') {
                $access = 'read';
            }
        }

        return $access;
    }

    public function portalRoute(): string
    {
        foreach (PortalRole::PAGES as $key => $page) {
            if ($this->pageAccess($key) !== null) {
                return $page['route'];
            }
        }

        return 'dashboard';
    }

    public function medicineLogs(): HasMany
    {
        return $this->hasMany(MedicineLog::class, 'administered_by');
    }

    public function ledgerTransactions(): HasMany
    {
        return $this->hasMany(LedgerTransaction::class, 'recorded_by');
    }
}
