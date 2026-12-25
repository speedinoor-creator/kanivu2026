<?php

namespace App\Providers;

use App\Models\Page;
use App\Models\PortalRole;
use App\Models\User;
use App\Support\HomeContent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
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
        Vite::useBuildDirectory('kanivu-build');

        view()->composer('layouts.public', function (View $view): void {
            if (! isset($view->getData()['home'])) {
                $view->with('home', HomeContent::values(Page::where('slug', 'home')->first()));
            }
        });

        foreach (array_keys(PortalRole::PAGES) as $page) {
            Gate::define("view-{$page}", fn (User $user): bool => $user->pageAccess($page) !== null);
            Gate::define("manage-{$page}", fn (User $user): bool => $user->pageAccess($page) === 'full');
        }

        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->isAdmin());
    }
}
