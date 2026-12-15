<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\CustomDesign;
use App\Services\ProductStockService;

/**
 * The cart is stored per user in `cart_items`, so it survives signing out,
 * session expiry, and moving between devices. Lines are addressed by a key of
 * product id, plus design id when the line carries a customization.
 */
class CartController extends Controller
{
    use \App\Http\Controllers\Concerns\SavesCustomDesign;

    /**
     * View the Cart Page
     */
    public function index()
    {
        $this->absorbSessionCart();

        return view('customer.cart.index', [
            'cart' => $this->cartForView(),
            'updates' => $this->updateDefaults(),
        ]);
    }

    /**
     * How the "How should we update you?" boxes start: as the customer left
     * them on their last order. A first order emails, as every order did
     * before the choice existed, and texts only when asked, since each text
     * spends a credit.
     *
     * @return array{email: bool, sms: bool, phone: ?string}
     */
    private function updateDefaults(): array
    {
        $phone = auth()->user()->routeNotificationForSms();

        $last = \App\Models\Order::where('user_id', auth()->id())
            ->orderByDesc('order_id')
            ->first(['notify_email', 'notify_sms']);

        return [
            'email' => $last ? (bool) $last->notify_email : true,
            'sms' => $phone !== null && $last && $last->notify_sms,
            'phone' => $phone,
        ];
    }

    /**
     * Add an item to the cart
     */
    public function add(Request $request)
    {
        $this->absorbSessionCart();

        // Whole numbers or nothing: anything else used to end in a server error.
        $productId = filter_var($request->input('product_id'), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
        $quantity = max(1, (int) $request->input('quantity', 1));
        $recipe = $request->input('custom_recipe');

        $product = Product::findOrFail($productId);
        $stock = app(ProductStockService::class);

        $price = $product->price;
        $designId = filter_var($request->input('custom_design_id'), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
        $design = null;

        // Handle Customization
        if ($recipe) {
            $recipeData = $this->readRecipe($recipe);

            if ($recipeData === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'The design data could not be read. Reload the studio and try again.',
                ], 422);
            }

            // Save/Update Design (Normalized), and measure its ink off the
            // print the studio sent with it.
            $design = $this->saveCustomDesign($request, $designId, $product->product_id, $recipeData);
            $designId = $design->custom_design_id;

            // Price the saved design through the model so the cart, My Designs
            // and the studio's live quote all agree — element fees plus the
            // selected texture's price modifier.
            $design->setRelation('product', $product);
            $price = $design->calculated_price;

            // The design says which size and colour it is for.
            $variant = $stock->variantForDesign($product, $design);
        } else {
            // A plain product stocked per size or colour needs the shopper to
            // say which: a Navy 5XL and a White Medium are different stock.
            $size = $request->input('size');
            $colorId = $request->input('color_id');

            if ($missing = $stock->missingChoice($product, $size, $colorId)) {
                return response()->json([
                    'success' => false,
                    'message' => "Please pick a {$missing} first.",
                    'needs' => $missing,
                ], 422);
            }

            $variant = $product->variantFor($size, $colorId);

            // A garment costs more in a bigger size (Customization Pricing →
            // Sizes), bought plain as much as customised.
            $price = $product->priceForSize($size);
        }

        // Check if stock is available — of the cell, where the product has cells.
        $available = $stock->available($product, $variant);
        $what = $variant && $variant->label !== '' ? "{$product->name} ({$variant->label})" : $product->name;

        if ($available < $quantity) {
            return response()->json([
                'success' => false,
                'message' => "Insufficient stock! Only {$available} {$product->unit} of {$what} available."
            ], 400);
        }

        $line = CartItem::where('user_id', auth()->id())
            ->where('product_id', $product->product_id)
            ->where('custom_design_id', $designId)
            ->where('product_variant_id', $variant?->product_variant_id)
            ->first();

        if ($line) {
            $newQuantity = $line->quantity + $quantity;

            if ($available < $newQuantity) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot add more. Stock limit reached!"
                ], 400);
            }

            $line->update(['quantity' => $newQuantity, 'price' => $price]);
        } else {
            CartItem::create([
                'user_id' => auth()->id(),
                'product_id' => $product->product_id,
                'product_variant_id' => $variant?->product_variant_id,
                'custom_design_id' => $designId,
                'quantity' => $quantity,
                'price' => $price,
            ]);
        }

        $message = 'Product added to cart successfully!';
        if ($recipe) {
            if ($design->wasRecentlyCreated) {
                $message = 'Design saved and added to cart!';
                \App\Support\Notifier::staffAndAdmins(new \App\Notifications\CustomDesignSubmitted($design));
            } elseif ($design->wasChanged()) {
                $message = 'Design updated and added to cart!';
            } else {
                $message = 'Product added to cart!'; // Already saved design
            }
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'cart_count' => $this->getCartCount(),
            'design_id' => $designId
        ]);
    }

    /**
     * Update cart item quantity
     */
    public function update(Request $request)
    {
        $key = (string) $request->input('product_id');
        $quantity = (int) $request->input('quantity');

        $line = $this->lineForKey($key);

        if ($line && $quantity > 0) {
            $product = $line->product;

            if (! $product || app(ProductStockService::class)->available($product, $line->productVariant) < $quantity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient stock!'
                ], 400);
            }

            $line->update(['quantity' => $quantity]);

            return response()->json([
                'success' => true,
                'message' => 'Cart updated.',
                'cart_count' => $this->getCartCount()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to update cart.'
        ], 400);
    }

    /**
     * Remove an item from the cart
     */
    public function remove(Request $request)
    {
        $line = $this->lineForKey((string) $request->input('product_id'));

        if ($line) {
            $line->delete();

            return response()->json([
                'success' => true,
                'message' => 'Item removed from cart.',
                'cart_count' => $this->getCartCount()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to remove item.'
        ], 400);
    }

    /**
     * Submit the selected lines for approval (ICTU suggestions #11).
     *
     * This used to be checkout. The order now goes to FabLab first, at the
     * system's estimate: an admin reviews it and sets the final price
     * (Admin\OrderController::review), and the customer checks out from My
     * Orders after that, choosing PAXS or a Purchase Request, or declines
     * (Customer\OrderController::checkout / decline).
     *
     * The stock is taken now, as checkout took it, so the items are held
     * while the order waits. Only how to hear about it is asked here; how to
     * pay and who it is for are asked at checkout, once the price is known.
     */
    public function submit(Request $request)
    {
        $selectedItems = $request->input('selected_items', []);

        // The page submits over AJAX and reads the answer as JSON. A
        // redirect here would come back as an HTML page and show as a bare
        // "Submit failed", so the reason has to travel as JSON too.
        if (empty($selectedItems)) {
            return $this->checkoutRefused($request, 'Please select at least one item to submit.');
        }

        $request->validate([
            'notify_email' => 'nullable|boolean',
            'notify_sms' => 'nullable|boolean',
        ]);

        // How the customer wants to hear about this order besides the bell.
        // A cart page loaded before the choice existed sends neither box,
        // and gets what every order got then: email, no texts.
        $notifyEmail = $request->boolean('notify_email', true);
        $notifySms = $request->boolean('notify_sms');

        if ($notifySms && auth()->user()->routeNotificationForSms() === null) {
            return $this->checkoutRefused($request, 'There is no phone number on your account to text. Add one in your Profile, or untick SMS.');
        }

        $lines = $this->linesForKeys($selectedItems);

        if ($lines->isEmpty()) {
            return $this->checkoutRefused($request, 'Selected items are no longer available in cart.');
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $stock = app(ProductStockService::class);

            $total = 0;
            foreach ($lines as $line) {
                $total += $line->price * $line->quantity;

                // Verify stock again just in case — of the cell the line takes.
                $product = $line->product;
                if (! $product || $stock->available($product, $line->productVariant) < $line->quantity) {
                    $what = $product?->name ?? 'unknown';
                    if ($line->productVariant && $line->productVariant->label !== '') {
                        $what .= " ({$line->productVariant->label})";
                    }
                    throw new \Exception("Insufficient stock for product: {$what}");
                }
            }

            // Two customers submitting in the same moment can read the same
            // daily sequence, so let the unique index settle it and take the
            // next number on the retry.
            $order = null;

            for ($attempt = 1; $attempt <= 5; $attempt++) {
                try {
                    $order = \App\Models\Order::create([
                        'order_number' => \App\Models\Order::nextOrderNumber(),
                        'user_id' => auth()->id(),
                        'status' => 'pending',
                        'price_first' => true,
                        // Asked at checkout; the column needs a value meanwhile,
                        // and nothing reads it until then (hasChosenPayment()).
                        'payment_method' => \App\Models\Order::METHOD_CASH,
                        'notify_email' => $notifyEmail,
                        'notify_sms' => $notifySms,
                        // An estimate until FabLab sets the final price.
                        'total_amount' => $total,
                        'estimated_total' => $total,
                    ]);

                    break;
                } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                    if ($attempt === 5) {
                        throw $e;
                    }
                }
            }

            foreach ($lines as $line) {
                \App\Models\OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $line->product_id,
                    'product_variant_id' => $line->product_variant_id,
                    'custom_design_id' => $line->custom_design_id,
                    'quantity' => $line->quantity,
                    'price' => $line->price,
                    'estimated_price' => $line->price,
                ]);

                // Held for the order, from the cell the line took.
                $stock->take($line->product, $line->productVariant, (int) $line->quantity);
            }

            // Only the submitted lines leave the cart; the rest stay put.
            CartItem::whereIn('cart_item_id', $lines->pluck('cart_item_id'))->delete();

            \Illuminate\Support\Facades\DB::commit();

            $order->loadMissing('user', 'orderItems.product');

            // Staff and admins have an order to price.
            \App\Support\Notifier::staffAndAdmins(new \App\Notifications\NewOrderPlaced($order));

            \App\Support\Notifier::customer($order->user, new \App\Notifications\OrderPlaced($order));

            $message = 'Order submitted for approval. FabLab will set the final price, and you check out from My Orders after that.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $message]);
            }

            return redirect()->route('customer.orders.index')->with('success', $message);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Submitting failed: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', 'Submitting failed: ' . $e->getMessage());
        }
    }

    /**
     * Get the total items in the cart
     */
    public function count()
    {
        $this->absorbSessionCart();

        return response()->json([
            'count' => $this->getCartCount()
        ]);
    }

    /**
     * The shape the cart view renders: keyed by line key, with the product's
     * current name, image and SKU resolved at read time.
     *
     * @return array<string, array<string, mixed>>
     */
    private function cartForView(): array
    {
        return CartItem::with(['product', 'customDesign', 'productVariant.color'])
            ->where('user_id', auth()->id())
            ->get()
            ->reject(fn (CartItem $line) => $line->product === null)
            ->mapWithKeys(function (CartItem $line) {
                $product = $line->product;
                $snapshot = $line->customDesign?->snapshot;

                return [$line->lineKey() => [
                    'product_id' => $product->product_id,
                    'custom_design_id' => $line->custom_design_id,
                    'name' => $product->name . ($line->custom_design_id ? ' (Customized)' : ''),
                    // "Navy Blue · L": the cell this line takes, for the shopper
                    // to see what they picked.
                    'variant' => $line->productVariant?->label ?: null,
                    'quantity' => $line->quantity,
                    'price' => $line->price,
                    'image' => $snapshot ?: $product->image_url,
                    'unit' => $product->unit,
                    'sku' => $product->sku,
                ]];
            })
            ->all();
    }

    /** Turn a checkout down before anything is written, in whichever shape the caller reads. */
    private function checkoutRefused(Request $request, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->back()->with('error', $message);
    }

    private function lineForKey(string $key): ?CartItem
    {
        if ($key === '') {
            return null;
        }

        [$productId, $designId, $variantId] = CartItem::parseKey($key);

        $line = CartItem::where('user_id', auth()->id())
            ->where('product_id', $productId)
            ->where('custom_design_id', $designId);

        // A design's key does not carry a variant: the recipe already names
        // the size and colour, so the design alone identifies the line. The
        // line still holds the cell it took, and matching on a null variant
        // here would find nothing — every custom checkout used to fail on it.
        if ($designId === null) {
            $line->where('product_variant_id', $variantId);
        }

        return $line->first();
    }

    /** @param array<int, string> $keys */
    private function linesForKeys(array $keys): \Illuminate\Support\Collection
    {
        return collect($keys)
            ->map(fn ($key) => $this->lineForKey((string) $key))
            ->filter()
            ->values();
    }

    /**
     * Helper to calculate cart count
     */
    private function getCartCount()
    {
        return (int) CartItem::where('user_id', auth()->id())->sum('quantity');
    }

    /**
     * Carts that were sitting in the session when this became a table are
     * moved across on the customer's next visit rather than being dropped.
     */
    private function absorbSessionCart(): void
    {
        $sessionCart = session()->get('cart', []);

        if (empty($sessionCart) || ! auth()->check()) {
            return;
        }

        foreach ($sessionCart as $item) {
            $productId = $item['product_id'] ?? null;
            if (! $productId || ! Product::find($productId)) {
                continue;
            }

            $designId = $item['custom_design_id'] ?? null;

            $line = CartItem::where('user_id', auth()->id())
                ->where('product_id', $productId)
                ->where('custom_design_id', $designId)
                ->first();

            if ($line) {
                $line->increment('quantity', (int) ($item['quantity'] ?? 1));
                continue;
            }

            CartItem::create([
                'user_id' => auth()->id(),
                'product_id' => $productId,
                'custom_design_id' => $designId,
                'quantity' => (int) ($item['quantity'] ?? 1),
                'price' => (float) ($item['price'] ?? 0),
            ]);
        }

        session()->forget('cart');
    }
}
