<?php

namespace App\Providers;

use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider {
    /**
     * Register any application services.
     */
    public function register(): void {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {
        Paginator::useBootstrapFour();

        Gate::define('admin', fn(User $user) => $user->isAdmin());
        Gate::define('export', fn(User $user) => $user->hasRole(UserRole::Admin, UserRole::Technician)); // BARU

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
