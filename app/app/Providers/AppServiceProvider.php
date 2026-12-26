<?php

namespace App\Providers;

use App\Models\Action;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Supplier\Supplier;
use App\Models\User;
use App\Policies\AdminResourcePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $files = glob(app_path('Helpers').'/*.php');

        foreach ($files as $key => $file) {
            require_once $file;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([
            Action::class,
            Customer::class,
            Order::class,
            OrderItem::class,
            Product::class,
            \App\Models\Supplier\Order::class,
            \App\Models\Supplier\OrderItem::class,
            Supplier::class,
            User::class,
        ] as $model) {
            Gate::policy($model, AdminResourcePolicy::class);
        }

        Gate::define('manage-admin-records', fn (User $user): bool => $user->isSuperadmin());

        // Register Vite image helper
        Vite::macro('image', fn (string $asset) => Vite::asset("resources/images/{$asset}"));

        // Prevent lazy loading in non-production environments
        Model::preventLazyLoading(! app()->isProduction());
    }
}
