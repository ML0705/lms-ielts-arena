<?php

namespace App\Providers;

use App\Models\Material;
use App\Policies\MaterialPolicy;
use App\Services\AssignmentDistributionService;
use Illuminate\Support\Facades\Auth;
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
        if (config('app.env') !== 'local' || isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            URL::forceScheme('https');
        }

        Gate::policy(Material::class, MaterialPolicy::class);

        View::composer(['layouts.app', 'layouts.sidebar'], function ($view) {
            if (Auth::check()) {
                app(AssignmentDistributionService::class)->activateDueDistributionsSafely();
            }

            $view->with(
                'unreadNotificationCount',
                Auth::check() ? Auth::user()->unreadNotifications()->count() : 0
            );
        });
    }
}
