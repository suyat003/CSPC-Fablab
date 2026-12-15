<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Texture;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * The admin's Purchase Orders page: buying stock and receiving it.
 *
 * - index(): the list, and the Add Purchase Order form on the same page
 *   (create() only redirects here). Opened from Stock Monitoring with
 *   ?supplier_id=, the form starts with that supplier's low items, each at
 *   the amount that brings it back to its low-stock line.
 * - store(): saves a `draft` PO numbered PO-YYYYMMDD-XXXX. A line is a
 *   product (or one size and colour of it), a raw material or a texture.
 * - updateStatus(): setting `delivered` puts all that is still due on the
 *   shelf; moving a (partly) delivered PO to any other status takes what
 *   came in back off (Services\PurchaseOrderReceiving). Staff and admins
 *   are told of every change.
 * - receive() and close(): one delivery at a time, from a trait shared with
 *   Staff\PurchaseOrderController (Concerns\ReceivesPurchaseDeliveries).
 */
class PurchaseOrderController extends Controller
{
    // Receive Delivery and Close: partial deliveries with notes (ICTU #6).
    use \App\Http\Controllers\Concerns\ReceivesPurchaseDeliveries;

    public function index(Request $request)
    {
        // Cast rather than lean on input()'s default: clearing a filter sends
        // `status=`, which ConvertEmptyStringsToNull turns into null. The key is
        // present, so the default never applies, and an un-cast null would sail
        // past the !== '' guard into a `where status is null` matching nothing.
        $search = (string) $request->input('search', '');
        $status = (string) $request->input('status', '');
        $date = (string) $request->input('date', '');
        $perPage = (int) $request->input('per_page', 10);
        // The sizes the page offers. Anything else (a huge or negative number
        // typed into the address bar) falls back to the default.
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = PurchaseOrder::with(['supplier', 'creator'])->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($s) use ($search) {
                        $s->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($date !== '') {
            switch ($date) {
                case 'today':
                    $query->whereDate('created_at', today());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', now()->month)
                        ->whereYear('created_at', now()->year);
                    break;
            }
        }

        $purchaseOrders = $query->paginate($perPage)->withQueryString();

        $statusCounts = PurchaseOrder::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // Data for Create Modal
        $suppliers = Supplier::all();
        $products = Product::all();
        $rawMaterials = RawMaterial::all();
        $textures = Texture::all();

        // Handle pre-fill if coming from suggestions
        $selectedSupplierId = $request->query('supplier_id');
        $prefillItems = [];

        if ($selectedSupplierId) {
            // 1. Find products with this default supplier that are low stock
            $lowStockProducts = Product::whereColumn('stock', '<=', 'low_stock_threshold')
                ->whereHas('suppliers', function ($q) use ($selectedSupplierId) {
                    $q->where('suppliers.supplier_id', $selectedSupplierId)
                        ->where('product_suppliers.is_default', true);
                })
                ->with([
                    'suppliers' => function ($q) use ($selectedSupplierId) {
                        $q->where('suppliers.supplier_id', $selectedSupplierId);
                    }
                ])
                ->get();

            foreach ($lowStockProducts as $product) {
                $supplierPivot = $product->suppliers->first()->pivot;
                // At least one: an item exactly at its line is on the watchlist too,
                // and used to get no line here.
                $needed = max(1, $product->low_stock_threshold - $product->stock);

                $qty = $needed;
                if (isset($supplierPivot->min_order_qty) && $qty < $supplierPivot->min_order_qty) {
                    $qty = $supplierPivot->min_order_qty;
                }

                $prefillItems[] = [
                    'type' => 'product',
                    'id' => $product->product_id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $qty,
                    'cost' => $supplierPivot->cost,
                    'unit' => $product->unit,
                    'variants' => $this->variantOptions($product),
                ];
            }

            // 2. Find raw materials with this supplier that are low stock
            $lowStockMaterials = RawMaterial::where('supplier_id', $selectedSupplierId)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->get();

            foreach ($lowStockMaterials as $material) {
                // At least one: an item exactly at its line is on the watchlist too,
                // and used to get no line here.
                $needed = max(1, $material->low_stock_threshold - $material->stock_quantity);

                $prefillItems[] = [
                    'type' => 'material',
                    'id' => $material->raw_material_id,
                    'name' => $material->name,
                    'sku' => 'MAT-' . $material->raw_material_id,
                    'quantity' => $needed,
                    'cost' => $material->cost_per_unit,
                    'unit' => $material->unit
                ];
            }

            // 3. Find textures with this supplier that are low stock
            $lowStockTextures = Texture::where('supplier_id', $selectedSupplierId)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->get();

            foreach ($lowStockTextures as $texture) {
                // At least one: an item exactly at its line is on the watchlist too,
                // and used to get no line here.
                $needed = max(1, $texture->low_stock_threshold - $texture->stock_quantity);

                $prefillItems[] = [
                    'type' => 'texture',
                    'id' => $texture->texture_id,
                    'name' => $texture->name,
                    'sku' => 'TEX-' . $texture->texture_id,
                    'quantity' => $needed,
                    'cost' => $texture->cost_per_unit,
                    'unit' => $texture->unit
                ];
            }
        }

        $supplierItems = [];
        foreach ($suppliers as $s) {
            $items = [];
            $supplierProducts = Product::whereHas('suppliers', function($q) use ($s) {
                $q->where('product_suppliers.supplier_id', $s->supplier_id);
            })->with(['suppliers' => function($q) use ($s) {
                $q->where('suppliers.supplier_id', $s->supplier_id);
            }])->get();

            foreach($supplierProducts as $p) {
                $cost = $p->price;
                $supplierInfo = $p->suppliers->first();
                if ($supplierInfo && $supplierInfo->pivot) {
                    $cost = $supplierInfo->pivot->cost ?? $p->price;
                }
                $items[] = [
                    'type' => 'product',
                    'id' => $p->product_id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'cost' => $cost,
                    // A product stocked per size and colour is ordered per
                    // cell, so the form can ask which.
                    'variants' => $this->variantOptions($p),
                ];
            }

            $supplierMaterials = RawMaterial::where('supplier_id', $s->supplier_id)->get();
            foreach($supplierMaterials as $m) {
                $items[] = [
                    'type' => 'material',
                    'id' => $m->raw_material_id,
                    'name' => $m->name,
                    'sku' => 'MAT-' . $m->raw_material_id,
                    'cost' => $m->cost_per_unit
                ];
            }

            $supplierTextures = Texture::where('supplier_id', $s->supplier_id)->get();
            foreach($supplierTextures as $t) {
                $items[] = [
                    'type' => 'texture',
                    'id' => $t->texture_id,
                    'name' => $t->name,
                    'sku' => 'TEX-' . $t->texture_id,
                    'cost' => $t->cost_per_unit
                ];
            }

            $supplierItems[$s->supplier_id] = $items;
        }

        return view('admin.purchase.index', compact(
            'purchaseOrders',
            'suppliers',
            'products',
            'rawMaterials',
            'textures',
            'selectedSupplierId',
            'prefillItems',
            'supplierItems',
            'search',
            'status',
            'date',
            'perPage',
            'statusCounts'
        ));
    }

    public function create(Request $request)
    {
        return redirect()->route('admin.purchase.index', $request->query());
    }

    /**
     * The size-and-colour cells of a product, for the form's cell picker:
     * `[{id, label, stock}]`, empty for a product stocked as a whole.
     *
     * @return array<int, array{id: int, label: string, stock: int}>
     */
    private function variantOptions(Product $product): array
    {
        if (! $product->tracksVariants()) {
            return [];
        }

        return $product->variants()->with('color')->get()
            ->map(fn ($v) => ['id' => $v->product_variant_id, 'label' => $v->label, 'stock' => (int) $v->stock])
            ->values()
            ->all();
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:suppliers,supplier_id',
            'expected_delivery_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,product_id',
            'items.*.product_variant_id' => 'nullable|exists:product_variants,product_variant_id',
            'items.*.raw_material_id' => 'nullable|exists:raw_materials,raw_material_id',
            'items.*.texture_id' => 'nullable|exists:textures,texture_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.cost' => 'required|numeric|min:0',
        ]);

        $totalCost = 0;
        foreach ($request->items as $item) {
            $totalCost += $item['quantity'] * $item['cost'];
        }

        $dateCode = now()->format('Ymd');
        $random = strtoupper(Str::random(4));
        $poNumber = "PO-{$dateCode}-{$random}";

        $po = PurchaseOrder::create([
            'po_number' => $poNumber,
            'supplier_id' => $request->supplier_id,
            'status' => 'draft',
            'expected_delivery_date' => $request->expected_delivery_date,
            'total_cost' => $totalCost,
            'created_by' => Auth::id(),
        ]);

        foreach ($request->items as $item) {
            PurchaseOrderItem::create([
                'purchase_order_id' => $po->purchase_order_id,
                'product_id' => $item['product_id'] ?? null,
                // Only meaningful with a product, and only a cell of that
                // product: anything else is dropped rather than stored.
                'product_variant_id' => ! empty($item['product_id']) && ! empty($item['product_variant_id'])
                    ? \App\Models\ProductVariant::where('product_id', $item['product_id'])->where('product_variant_id', $item['product_variant_id'])->value('product_variant_id')
                    : null,
                'raw_material_id' => $item['raw_material_id'] ?? null,
                'texture_id' => $item['texture_id'] ?? null,
                'quantity' => $item['quantity'],
                'cost' => $item['cost'],
            ]);
        }

        return redirect()->route('admin.purchase.index')->with('success', 'Purchase Order added as a draft.');
    }

    public function show($id)
    {
        $purchaseOrder = PurchaseOrder::with(['supplier', 'items.product', 'items.productVariant.color', 'items.rawMaterial', 'items.texture', 'creator', 'deliveries.items', 'deliveries.receiver'])->findOrFail($id);
        return view('admin.purchase.show', compact('purchaseOrder'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:draft,sent,confirmed,delivered,cancelled'
        ]);

        $po = PurchaseOrder::with(['items', 'supplier'])->findOrFail($id);
        $oldStatus = $po->status;
        $newStatus = $request->status;

        if ($refusal = $this->statusChangeRefusal($po, $newStatus)) {
            return back()->with('error', $refusal);
        }

        $receiving = app(\App\Services\PurchaseOrderReceiving::class);

        if ($newStatus === 'delivered' && $oldStatus !== 'delivered') {
            // Everything still to come, in one delivery at the lines' prices.
            $receiving->receiveRest($po, Auth::user());
        } elseif (in_array($oldStatus, ['partially_delivered', 'delivered'], true) && $newStatus !== $oldStatus) {
            // Back before delivery, or cancelled from there: what came in
            // goes back off the shelf.
            $receiving->undo($po, $newStatus, Auth::user());
        } else {
            $po->update(['status' => $newStatus]);
        }

        $po->refresh();

        if ($oldStatus !== $po->status) {
            \App\Support\Notifier::staffAndAdmins(new \App\Notifications\PurchaseOrderStatusChanged($po, $oldStatus, $po->status));
        }

        return back()->with('success', "Order status updated to " . PurchaseOrder::label($po->status));
    }
}
