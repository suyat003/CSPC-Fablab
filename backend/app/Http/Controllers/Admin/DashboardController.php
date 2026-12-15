<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\Texture;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The admin's Dashboard: figures and charts, worked out on every visit.
 * A day starts at midnight on the app's clock, which is UTC (8:00 AM in
 * Manila).
 *
 * - Total Revenue: the total of every completed order. Its growth badge
 *   compares the completed orders placed so far this month with those
 *   placed last month, by created_at, the way Services\SalesReport dates a
 *   sale.
 * - Today's Revenue: the total of the orders completed today
 *   (completed_at), whenever they were placed.
 * - Pending Orders: orders awaiting review (`pending`). Its growth badge
 *   compares the orders placed so far this month with those placed last
 *   month, whatever their status.
 * - Stock Alerts: the Stock Monitoring list (the needsRestock() scope on
 *   products, raw materials and textures).
 * - Products, Customers (with those who signed up this month), Suppliers,
 *   and Open POs (PurchaseOrder::OPEN).
 * - Stock Trend: the five products with the most units on orders placed in
 *   the last 30 days. Each line works back from today's stock, adding back
 *   what those orders took on the day each was placed, which is when the
 *   cart takes stock. A cancelled order gave its stock back, so it is left
 *   out. It is an estimate: deliveries, stock edits and the days a
 *   cancelled order held its stock are not in it.
 * - Top Products: the five with the most units on completed orders, all
 *   time.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $startOfToday = $now->copy()->startOfDay();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfLastMonth = $now->copy()->subMonth()->startOfMonth();
        $endOfLastMonth = $now->copy()->subMonth()->endOfMonth();

        // ---------------- Primary KPIs ----------------
        $totalRevenue = Order::where('status', 'completed')->sum('total_amount');
        // Completed today, however long ago it was placed.
        $todayRevenue = Order::where('status', 'completed')
            ->where('completed_at', '>=', $startOfToday)
            ->sum('total_amount');
        $pendingOrdersCount = Order::where('status', 'pending')->count();

        $lowStockProducts = Product::needsRestock()->count();
        $lowStockMaterials = RawMaterial::needsRestock()->count();
        $lowStockTextures = Texture::needsRestock()->count();
        $lowStockCount = $lowStockProducts + $lowStockMaterials + $lowStockTextures;

        // Month-over-month growth indicators
        $revenueThisMonth = Order::where('status', 'completed')
            ->where('created_at', '>=', $startOfMonth)
            ->sum('total_amount');
        $revenueLastMonth = Order::where('status', 'completed')
            ->whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])
            ->sum('total_amount');
        $revenueGrowth = $revenueLastMonth > 0
            ? round((($revenueThisMonth - $revenueLastMonth) / $revenueLastMonth) * 100, 1)
            : ($revenueThisMonth > 0 ? 100 : 0);

        $ordersThisMonth = Order::where('created_at', '>=', $startOfMonth)->count();
        $ordersLastMonth = Order::whereBetween('created_at', [$startOfLastMonth, $endOfLastMonth])->count();
        $orderGrowth = $ordersLastMonth > 0
            ? round((($ordersThisMonth - $ordersLastMonth) / $ordersLastMonth) * 100, 1)
            : ($ordersThisMonth > 0 ? 100 : 0);

        // ---------------- Secondary KPIs ----------------
        $totalProducts = Product::count();
        $totalCustomers = User::where('role', 'customer')->count();
        $totalSuppliers = Supplier::count();
        $pendingPOCount = PurchaseOrder::whereIn('status', PurchaseOrder::OPEN)->count();

        $newCustomersThisMonth = User::where('role', 'customer')
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        // ---------------- Charts ----------------
        // Stock trend: the five products most ordered in the last 30 days,
        // with each day's stock worked back from today's. The cart takes the
        // stock when an order is placed (ProductStockService::take()), so an
        // order counts on the day it was placed, whatever its status now. A
        // cancelled order gave its stock back, so it is left out.
        $days = 30;
        $stockTrendStart = $now->copy()->subDays($days)->startOfDay();
        $tookStock = fn ($order) => $order->where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $stockTrendStart);

        $topActiveProducts = Product::whereHas('orderItems.order', $tookStock)
            ->withSum(['orderItems as recent_sold' => fn ($items) => $items->whereHas('order', $tookStock)], 'quantity')
            ->orderByDesc('recent_sold')
            ->take(5)
            ->get();

        // What those orders took of each chosen product, day by day, in one query.
        $productIds = $topActiveProducts->pluck('product_id');
        $salesByProduct = collect();
        if ($productIds->isNotEmpty()) {
            $salesByProduct = DB::table('order_items')
                ->join('orders', 'orders.order_id', '=', 'order_items.order_id')
                ->whereIn('order_items.product_id', $productIds)
                ->where('orders.status', '!=', 'cancelled')
                ->where('orders.created_at', '>=', $stockTrendStart)
                ->selectRaw('order_items.product_id, DATE(orders.created_at) as day, SUM(order_items.quantity) as qty')
                ->groupBy('order_items.product_id', 'day')
                ->get()
                ->groupBy('product_id')
                ->map(fn ($rows) => $rows->pluck('qty', 'day'));
        }

        // Build labels (chronological) and per-product reverse-calculated stock levels
        $stockLabels = [];
        for ($i = $days; $i >= 0; $i--) {
            $stockLabels[] = $now->copy()->subDays($i)->format('M j');
        }

        $stockSeries = $topActiveProducts->map(function ($product) use ($now, $days, $salesByProduct) {
            $dailySales = $salesByProduct[$product->product_id] ?? collect();
            $points = [];
            $cumulativeSold = 0;

            // Walk back from today: stock at the end of day i is today's
            // stock plus what the orders placed after day i took.
            for ($i = 0; $i <= $days; $i++) {
                $date = $now->copy()->subDays($i);
                $points[] = max(0, (int) ($product->stock + $cumulativeSold));
                $cumulativeSold += (int) ($dailySales[$date->format('Y-m-d')] ?? 0);
            }

            return [
                'name' => $product->name,
                'data' => array_reverse($points),
            ];
        })->values();

        // ---------------- Activity Lists ----------------
        $topProducts = Product::with('category')
            ->withSum(['orderItems as total_sold' => function ($query) {
                $query->whereHas('order', function ($q) {
                    $q->where('status', 'completed');
                });
            }], 'quantity')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        return view('admin.dashboard.dashboard', compact(
            'totalRevenue',
            'todayRevenue',
            'pendingOrdersCount',
            'lowStockCount',
            'revenueGrowth',
            'orderGrowth',
            'totalProducts',
            'totalCustomers',
            'totalSuppliers',
            'pendingPOCount',
            'newCustomersThisMonth',
            'stockLabels',
            'stockSeries',
            'topProducts'
        ));
    }
}
