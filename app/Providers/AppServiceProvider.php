<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Services\CartService;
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
        /*
         * §4.1 / §5.5 — permission gate used by every admin route group:
         * Gate::authorize('manage', 'users') → only admins, etc.
         */
        Gate::define('manage', function ($user, ?string $module = null) {
            if ($module === null || $module === '') {
                // Called without a module (e.g. "@can('manage')"): allow only
                // full admins, so a missing argument never widens access.
                return $user->isAdmin();
            }

            return $user->canManage($module);
        });

        /*
         * Shared data for the public layout: restaurant settings,
         * navigation categories and live cart counter.
         */
        View::composer(['layouts.app', 'layouts.admin'], function ($view) {
            $view->with('siteName', BusinessSetting::get('restaurant_name'));
            $view->with('navCategories', Category::where('active', true)
                ->orderBy('sort_order')->get());
            $view->with('cartCount', app(CartService::class)->count());
        });
    }
}
