<?php

namespace App\Providers;

use App\Models\Page;
use App\Models\User;
use App\Support\HomeContent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        view()->composer('layouts.public', function (View $view): void {
            if (! isset($view->getData()['home'])) {
                $view->with('home', HomeContent::values(Page::where('slug', 'home')->first()));
            }
        });

        Gate::define('manage-cms', fn (User $user): bool => $user->is_active && $user->hasRole([User::ROLE_ADMIN, User::ROLE_STAFF]));
        Gate::define('manage-food', fn (User $user): bool => $user->is_active && $user->hasRole([User::ROLE_ADMIN, User::ROLE_STAFF]));
        Gate::define('manage-meds', fn (User $user): bool => $user->is_active && $user->hasRole([User::ROLE_ADMIN, User::ROLE_CARETAKER]));
        Gate::define('manage-accounting', fn (User $user): bool => $user->is_active && $user->hasRole([User::ROLE_ADMIN, User::ROLE_ACCOUNTANT]));
        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->isAdmin());
        Gate::define('view-qr-codes', fn (User $user): bool => $user->is_active && $user->hasRole([User::ROLE_ADMIN, User::ROLE_STAFF, User::ROLE_CARETAKER]));
    }
}
