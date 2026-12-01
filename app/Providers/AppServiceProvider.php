<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use App\View\Composers\NavbarComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();

        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('export', fn (User $user) => $user->hasRole(UserRole::Admin, UserRole::Technician)); // BARU

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
        View::composer('layouts.app', NavbarComposer::class);
    }
}
