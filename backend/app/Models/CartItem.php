<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One line of a customer's cart: a product, how many, and the unit price
 * worked out when it was added.
 *
 * Table cart_items. The cart is kept in the database, not the session, so
 * it survives signing out and moving to another device. A line may also
 * name a saved design (custom_design_id) or the size-and-colour cell it
 * takes (product_variant_id). Two designs, sizes or colours of one product
 * are separate lines, and lineKey() is how the cart page tells them apart.
 *
 * A line holds no stock. Customer\CartController::submit() takes it when
 * the chosen lines become an order, and their prices become the order's
 * estimate.
 */
class CartItem extends Model
{
    protected $primaryKey = 'cart_item_id';

    protected $fillable = [
        'user_id',
        'product_id',
        'product_variant_id',
        'custom_design_id',
        'quantity',
        'price',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function customDesign()
    {
        return $this->belongsTo(CustomDesign::class, 'custom_design_id', 'custom_design_id');
    }

    /** The size-and-colour cell this line takes, for a product that has them. */
    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id', 'product_variant_id');
    }

    /**
     * The identifier the cart UI uses for a line. Two designs of the same
     * product are different things to make, so they stay separate lines —
     * and so do two sizes or colours of a plain one.
     */
    public function lineKey(): string
    {
        return self::keyFor($this->product_id, $this->custom_design_id, $this->product_variant_id);
    }

    public static function keyFor(int|string $productId, int|string|null $designId, int|string|null $variantId = null): string
    {
        if ($designId) {
            return "{$productId}_custom_{$designId}";
        }

        return $variantId ? "{$productId}_v_{$variantId}" : (string) $productId;
    }

    /**
     * Split a line key back into its parts.
     *
     * @return array{0: int, 1: int|null, 2: int|null}  product, design, variant
     */
    public static function parseKey(string $key): array
    {
        if (str_contains($key, '_custom_')) {
            [$productId, $designId] = explode('_custom_', $key, 2);

            return [(int) $productId, (int) $designId, null];
        }

        if (str_contains($key, '_v_')) {
            [$productId, $variantId] = explode('_v_', $key, 2);

            return [(int) $productId, null, (int) $variantId];
        }

        return [(int) $key, null, null];
    }
}
