<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\RawMaterial;
use App\Models\Texture;
use Illuminate\Support\Carbon;

/**
 * The staff Dashboard: the day's orders and stock at a glance.
 *
 * index() counts everything straight from the models, with no service:
 * - Tiles: orders to review (pending), processing, ready for pickup and
 *   completed today (completed_at since midnight, UTC); products, raw
 *   materials and textures at or below their low-stock line
 *   (needsRestock()); purchase orders awaiting delivery.
 * - Charts: orders placed on each of the last 7 days, and open orders by
 *   status.
 * - Lists: the Order Queue (the 6 oldest orders still pending, approved,
 *   paid or processing) and Critical Stock (the 5 products lowest against
 *   their low-stock line).
 *
 * Unlike Admin\DashboardController, which is built around sales (revenue,
 * growth, best sellers), this page shows no money figures.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $startOfToday = $now->copy()->startOfDay();

        // ---------------- Order Pipeline KPIs ----------------
        $pendingCount = Order::where('status', 'pending')->count();
        $processingCount = Order::where('status', 'processing')->count();
        $readyCount = Order::where('status', 'ready_for_pickup')->count();
        $completedTodayCount = Order::where('status', 'completed')
            ->where('completed_at', '>=', $startOfToday)
            ->count();

        // ---------------- Stock Alerts ----------------
        $lowStockProducts = Product::needsRestock()->count();
        $lowStockMaterials = RawMaterial::needsRestock()->count();
        $lowStockTextures = Texture::needsRestock()->count();

        $incomingPOCount = PurchaseOrder::whereIn('status', PurchaseOrder::AWAITING_DELIVERY)->count();

        // ---------------- Charts ----------------
        // Order status breakdown (live pipeline)
        $orderStatusBreakdown = Order::selectRaw('status, COUNT(*) as count')
            ->whereIn('status', ['pending', 'approved', 'paid', 'processing', 'ready_for_pickup'])
            ->groupBy('status')
            ->get();

        // Daily orders (last 7 days) — operational activity trend
        $dailyOrders = collect();
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i)->startOfDay();
            $count = Order::whereBetween('created_at', [$day, $day->copy()->endOfDay()])->count();
            $dailyOrders->push([
                'label' => $day->format('D'),
                'date' => $day->format('M j'),
                'count' => $count,
            ]);
        }

        // ---------------- Action Lists ----------------
        // Orders needing staff action (pending, approved, paid or
        // processing), oldest first
        $orderQueue = Order::with('user')
            ->whereIn('status', ['pending', 'approved', 'paid', 'processing'])
            ->orderBy('created_at')
            ->take(6)
            ->get();

        // Critical stock — products closest to or below threshold
        $criticalStockProducts = Product::with('category')
            ->needsRestock()
            ->orderByRaw('(stock / NULLIF(low_stock_threshold, 0)) ASC')
            ->take(5)
            ->get();

        return view('staff.dashboard.dashboard', compact(
            'pendingCount',
            'processingCount',
            'readyCount',
            'completedTodayCount',
            'lowStockProducts',
            'lowStockMaterials',
            'lowStockTextures',
            'incomingPOCount',
            'orderStatusBreakdown',
            'dailyOrders',
            'orderQueue',
            'criticalStockProducts'
        ));
    }
}
