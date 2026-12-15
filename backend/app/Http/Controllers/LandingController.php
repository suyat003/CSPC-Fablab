<?php

namespace App\Http\Controllers;

use App\Models\CustomizationRate;
use App\Models\Product;

/**
 * The public home page at /, open to anyone, signed in or not.
 *
 * ICTU asked for the products to be visible before anyone signs in
 * (2026-11-29), so a visitor knows what the FabLab makes before creating an
 * account. The Products section lists what the shop sells, through the same
 * Product::forSale() filter as Customer\ShopController.
 *
 * Visitors see whether a product is available, not how many are in stock.
 * Each card's Customize and Order buttons lead to customer pages, so a guest
 * is sent to Google sign-in first and brought back to that product after
 * (see AuthController::continueToIntended).
 *
 * The most ordered come first (Product::scopeMostOrdered). The section opens
 * on three of them, with a fourth card, Show more, that leads to Google
 * sign-in for the rest (2026-12-06).
 */
class LandingController extends Controller
{
    public function index()
    {
        $products = Product::with(['category', 'colors'])->forSale()->mostOrdered()->get();

        // A row holds four cards: three products and Show more. Four products
        // or fewer all fit, so nothing is held back.
        $leading = $products->count() > 4 ? 3 : $products->count();

        // The chips above the grid: only categories that have something in it.
        $categories = $products->map(fn (Product $product) => $product->category?->name)
            ->filter()->unique()->sort()->values();

        // Every sized product comes in the shop's full size list, Small to
        // 5XL (Product::variantMatrix), so one range describes them all.
        $sizes = collect(CustomizationRate::sizes())->pluck('short');
        $sizeRange = $sizes->count() > 1 ? $sizes->first() . '–' . $sizes->last() : $sizes->first();

        // The Contact section and the footer show only the details that are
        // set (config/fablab.php), never a made-up one.
        $facebook = (string) config('fablab.facebook_url');
        $contact = [
            'email' => config('fablab.contact_email'),
            'phone' => config('fablab.contact_phone'),
            'hours' => config('fablab.office_hours'),
            // It goes into a link, so only a real https page.
            'facebook' => str_starts_with($facebook, 'https://') && filter_var($facebook, FILTER_VALIDATE_URL) ? $facebook : null,
        ];

        return view('landing.index', compact('products', 'leading', 'categories', 'sizeRange', 'contact'));
    }
}
