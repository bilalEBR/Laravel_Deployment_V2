<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema; // ✅ <-- ADD THIS LINE
use Illuminate\Support\Facades\Gate;
use App\Models\Hotel;
use App\Models\MenuItem;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\FeedBack;
use App\Policies\HotelPolicy;
use App\Policies\MenuItemPolicy;
use App\Policies\MenuCategoryPolicy;
use App\Policies\OrderPolicy;
use App\Policies\FeedBackPolicy;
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

        Schema::defaultStringLength(191); // ✅ This line works only with the import above
        Gate::Policy(Hotel::class, HotelPolicy::class);
        Gate::Policy(MenuItem::class, MenuItemPolicy::class);
        Gate::Policy(MenuCategory::class, MenuCategoryPolicy::class);
        Gate::Policy(Order::class, OrderPolicy::class);
        Gate::Policy(FeedBack::class, FeedBackPolicy::class);

    }
}
