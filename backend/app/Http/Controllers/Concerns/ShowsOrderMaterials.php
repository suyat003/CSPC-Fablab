<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Order;
use App\Services\InkEstimator;
use App\Services\OrderStockService;
use Illuminate\Http\Request;

/**
 * "What will this take off the shelf?", answered for one order.
 *
 * Both order screens ask it at the moment it matters — the admin before
 * approving, staff before starting production — and neither could answer it
 * before: the review modal checked finished-goods stock and said nothing about
 * the materials the order would actually draw.
 *
 * Fetched when the modal opens rather than embedded in the list, because
 * working it out means walking two bills of materials per line and the list
 * shows ten orders at a time. Nine of those answers would be thrown away.
 */
trait ShowsOrderMaterials
{
    /**
     * `?ink=size|measured` asks for the forecast worked out that way, for
     * the review's ink switch (ICTU #5), and `?ink=none` for it without any
     * ink, for the No ink switch; without it, the order's own.
     */
    public function materials(Request $request, $id, OrderStockService $stock)
    {
        $order = Order::findOrFail($id);
        $ink = in_array($request->query('ink'), InkEstimator::BASES, true) ? $request->query('ink') : null;

        return response()->json(
            $stock->plannedDraw($order, $ink) + ['order_number' => $order->order_number]
        );
    }
}
