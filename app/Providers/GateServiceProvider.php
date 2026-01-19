<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class GateServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        /**
         * Laravel Permissions Package Super-Admin
         * 
         * Implicitly grant "Super Admin" role all permissions
         * This works in the app by using gate-related functions like auth()->user()->can() and @can()
         */
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });

        Gate::after(function ($user, $ability) {
            return in_array($user->email, [
                'patrixsmart@gmail.com',
            ]);
        });
    }
}
