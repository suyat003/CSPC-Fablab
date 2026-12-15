<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * App-wide setup, run on every request and artisan command. It is the app's
 * only service provider (bootstrap/providers.php).
 *
 * boot():
 * - Forces https:// links when APP_URL starts with https://, for a reverse
 *   proxy that ends HTTPS but doesn't send X-Forwarded-Proto.
 * - Draws pagination links with Bootstrap 5 markup.
 * - Attaches Observers\StockLevelObserver to Product, ProductVariant,
 *   RawMaterial and Texture: it raises the low- and out-of-stock alerts.
 * - Gives the customer sidebar its My Orders badge, the count of their
 *   orders still under way (not completed or cancelled), and the card for
 *   the newest of them.
 *
 * register() is empty.
 */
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
        // An https:// site keeps every link and form on https://, even when
        // the request reached PHP as plain HTTP. That happens behind a
        // reverse proxy that ends HTTPS but doesn't send X-Forwarded-Proto.
        // Without this, pages point back to http:// and browsers block the
        // mixed content.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \Illuminate\Pagination\Paginator::useBootstrapFive();

        // Stock alerts cover everything the shop counts, not just products.
        \App\Models\Product::observe(\App\Observers\StockLevelObserver::class);
        // A size-and-colour cell alerts on its own, naming the cell.
        \App\Models\ProductVariant::observe(\App\Observers\StockLevelObserver::class);
        \App\Models\RawMaterial::observe(\App\Observers\StockLevelObserver::class);
        \App\Models\Texture::observe(\App\Observers\StockLevelObserver::class);

        \Illuminate\Support\Facades\View::composer('customer.partials.sidebar', function ($view) {
            $count = 0;
            $latestActiveOrder = null;
            if (\Illuminate\Support\Facades\Auth::check()) {
                $userId = \Illuminate\Support\Facades\Auth::id();
                // Every order still under way, from review to handover. That
                // takes in each one waiting on the customer: to check out
                // (price_set), pay at PAXS (approved), enter the PR number
                // (awaiting_pr) or collect it (ready_for_pickup).
                $activeStatuses = array_values(array_diff(\App\Models\Order::STATUSES, ['completed', 'cancelled']));

                $count = \App\Models\Order::where('user_id', $userId)
                    ->whereIn('status', $activeStatuses)
                    ->count();

                $latestActiveOrder = \App\Models\Order::with(['orderItems.product', 'orderItems.customDesign'])
                    ->where('user_id', $userId)
                    ->whereIn('status', $activeStatuses)
                    ->latest('created_at')
                    ->first();
            }
            $view->with('inProgressCount', $count);
            $view->with('latestActiveOrder', $latestActiveOrder);
        });
    }
}
