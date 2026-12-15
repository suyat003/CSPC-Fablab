<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Texture;

/**
 * The customer's 3D studio (Customize Product) and My Designs.
 *
 * - index(): opens the studio on a product (?product_id=) or on one of the
 *   customer's saved designs (?design_id=). It hands the page the product's
 *   textures and colours (every colour if none are assigned), the stock of
 *   each size and colour, and the rates from Customization Pricing, so the
 *   live quote matches what the cart charges. The studio itself is
 *   JavaScript in public/js/customizer/ (Three.js).
 * - save(): the studio's Save button. The SavesCustomDesign trait, shared
 *   with CartController's Add to Cart, writes the design and measures its
 *   ink. A new design notifies staff and admins.
 * - myDesigns() and destroy(): the My Designs page (Personal Design in the
 *   sidebar), and deleting from it.
 *
 * Only the signed-in customer's own designs are ever opened or changed.
 */
class CustomizeController extends Controller
{
    use \App\Http\Controllers\Concerns\SavesCustomDesign;

    public function index(Request $request)
    {
        $productId = $request->query('product_id');
        $designId = $request->query('design_id');
        $product = null;
        $design = null;
        $initialShape = 't-shirt'; // Default

        if ($designId) {
            // Only one of the customer's own designs. The number is in the
            // address bar, so any other would open someone else's artwork;
            // a design that isn't theirs opens like one that doesn't exist.
            $design = \App\Models\CustomDesign::where('custom_design_id', $designId)
                ->where('user_id', auth()->id())
                ->first();
            if ($design) {
                $productId = $design->product_id;
                $initialShape = $design->recipe['base_style'] ?? 't-shirt';
            }
        }

        if ($productId) {
            $product = Product::find($productId);
            // If not loading a specific design, auto-detect the shape. A product
            // the studio has no model for keeps the default, which is why only
            // products on that list are marked customizable.
            if ($product && !$design) {
                $initialShape = $product->customizerShape() ?? $initialShape;
            }
        }

        $requiresSelection = false;
        if (!$product && !$design) {
            $requiresSelection = true;
        }

        // Finishes: a design carries one or the other, never both.
        //
        // Textures are exactly what the admin assigned. Assigning none is how a
        // product says it has no patterned finish — the assignment page promises
        // "only textures assigned here will appear in the customizer" — so there
        // is no fall back to the whole catalogue, which used to offer every
        // texture on a product the admin had deliberately left bare.
        //
        // Colours keep their fallback, which their assignment page documents:
        // assign none and every colour is offered.
        if ($product) {
            $product->load(['textures', 'colors']);
            $textures = $product->textures;
            $colors = $product->colors->isNotEmpty() ? $product->colors : \App\Models\Color::orderBy('name')->get();
        } else {
            $textures = Texture::all();
            $colors = \App\Models\Color::orderBy('name')->get();
        }

        // The studio opens on the plain product. A texture is never
        // pre-selected: it is a surcharge the customer opts into, and opening
        // a white mug wrapped in leather priced it in before they chose it.
        // A product with colours of its own starts in the first of them, the
        // colour whose stock a design that names none is taken from
        // (Product::defaultColorId). One with none starts untinted, as the
        // model ships, not in the first colour of the whole catalogue — that
        // opened a white mug in Cherry Red.
        $defaultColorId = $product?->defaultColorId();

        // The studio quotes live in the browser, so it needs the same rates the
        // cart will price the design with when it arrives — and the same size
        // list, Small to 5XL, so its buttons and the surcharges line up.
        $rates = \App\Models\CustomizationRate::amounts();
        $sizes = \App\Models\CustomizationRate::sizes();

        // Whether this product comes in sizes at all — a mug does not, and
        // then the studio shows no size buttons — and the stock of each of
        // its size-and-colour cells, so a cell that is empty can be greyed
        // out before the cart refuses it.
        $hasSizes = $product ? (bool) $product->has_sizes : true;
        $variants = $product
            ? $product->variants()->with('color')->get()->map(fn ($v) => [
                'size' => $v->size,
                'color_id' => $v->color_id,
                'stock' => (int) $v->stock,
            ])->values()->all()
            : [];

        return view('customer.prod-customize.customize-product', compact('product', 'initialShape', 'design', 'requiresSelection', 'textures', 'colors', 'defaultColorId', 'rates', 'sizes', 'hasSizes', 'variants'));
    }

    public function save(Request $request)
    {
        // Whole numbers or nothing: anything else used to end in a server error.
        $productId = filter_var($request->input('product_id'), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
        $designId = filter_var($request->input('design_id'), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
        $recipe = $request->input('custom_recipe');

        if (!$recipe) {
            return response()->json(['success' => false, 'message' => 'Design data is missing.'], 400);
        }

        $recipeData = $this->readRecipe($recipe);

        if ($recipeData === null) {
            return response()->json(['success' => false, 'message' => 'The design data could not be read. Reload the studio and try again.'], 400);
        }

        // The studio opened without a product, or one since deleted.
        if ($productId === null || ! Product::whereKey($productId)->exists()) {
            return response()->json(['success' => false, 'message' => 'Pick a base product before saving your design.'], 400);
        }

        // Update existing if designId is provided, otherwise create new — and
        // measure the design's ink off the print the studio sent with it.
        $design = $this->saveCustomDesign($request, $designId, $productId, $recipeData);

        $message = 'Design saved to your personal collection!';
        if ($design->wasRecentlyCreated) {
            \App\Support\Notifier::staffAndAdmins(new \App\Notifications\CustomDesignSubmitted($design));
        } else {
            $message = $design->wasChanged() ? 'Design changes updated successfully!' : 'Design is already up to date in your collection!';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'design_id' => $design->custom_design_id
        ]);
    }

    public function myDesigns()
    {
        $designs = auth()->user()->customDesigns()->with('product')->latest()->get();

        // The preview modal resolves each design's texture out of this.
        $customizerTextures = Texture::customizerPayload();

        return view('customer.prod-customize.my-designs', compact('designs', 'customizerTextures'));
    }

    public function destroy($id)
    {
        $design = \App\Models\CustomDesign::where('custom_design_id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$design) {
            return response()->json(['success' => false, 'message' => 'Design not found or unauthorized.'], 404);
        }

        // An order keeps pointing at its design (order_items has no foreign
        // key to stop it): staff make the order from it, its stock is worked
        // out from it, and the order history shows it. So a design on any
        // order stays. In a cart only, it goes, and the cart line with it.
        if ($design->orderItems()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'This design is on an order, so it stays in your collection. The shop needs it to make and show that order.',
            ], 409);
        }

        $design->delete();

        return response()->json(['success' => true, 'message' => 'Design deleted successfully!']);
    }
}
