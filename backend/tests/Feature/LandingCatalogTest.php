<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\TestCase;

/**
 * ICTU asked for the products to be visible before anyone signs in, so the
 * landing page lists what the shop sells. A visitor sees whether each one is
 * available, never how many are in stock, and its Customize and Order buttons
 * lead into the shop through sign-in.
 */
class LandingCatalogTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A visitor sees the landing page once they've accepted the Privacy Policy.
        $this->acceptPrivacyPolicy();
    }

    /** @param  array<string, mixed>  $overrides */
    private function product(array $overrides = []): Product
    {
        $category = Category::firstOrCreate(
            ['name' => $overrides['category'] ?? 'Merchandise'],
            ['description' => 'Test category']
        );
        unset($overrides['category']);

        return Product::create(array_merge([
            'sku' => 'SKU-' . uniqid(), 'name' => 'Canvas Tote Bag', 'price' => 190, 'stock' => 25, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'is_customizable' => false,
            'low_stock_threshold' => 5,
        ], $overrides));
    }

    /** One order of $quantity of the product. */
    private function ordered(Product $product, int $quantity = 1, string $status = 'completed'): void
    {
        $buyer = User::firstOrCreate(['email' => 'buyer@example.test'], [
            'fullname' => 'Juan Buyer', 'password' => null, 'role' => 'customer',
            'contact_number' => '09171234568', 'phone_verified' => true, 'email_verified_at' => now(),
        ]);

        $order = Order::create([
            'order_number' => 'ORDR-TEST-' . (Order::count() + 1), 'user_id' => $buyer->id,
            'status' => $status, 'total_amount' => $product->price * $quantity,
        ]);

        OrderItem::create([
            'order_id' => $order->order_id, 'product_id' => $product->product_id,
            'quantity' => $quantity, 'price' => $product->price,
        ]);
    }

    private function customer(): User
    {
        return User::create([
            'fullname' => 'Maria Santos', 'email' => 'maria@example.test', 'password' => null,
            'role' => 'customer', 'contact_number' => '09171234567', 'phone_verified' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_visitors_see_the_products_the_shop_sells(): void
    {
        $this->product(['name' => 'Canvas Tote Bag']);
        $this->product(['name' => 'Engraved Plaque', 'status' => 'functional', 'category' => 'Finished Goods']);
        $this->product(['name' => 'Unpriced Lanyard', 'price' => 0]);
        $this->product(['name' => 'Defective Keychain', 'status' => 'defective']);
        $this->product(['name' => 'Deleted Coaster'])->delete();

        $this->get('/')->assertOk()
            ->assertSee('Canvas Tote Bag')
            ->assertSee('Engraved Plaque')
            ->assertDontSee('Unpriced Lanyard')
            ->assertDontSee('Defective Keychain')
            ->assertDontSee('Deleted Coaster')
            // A chip per category that has something in it.
            ->assertSee('data-category="Finished Goods"', false)
            ->assertSee('data-category="Merchandise"', false);
    }

    public function test_visitors_see_availability_but_not_stock_counts(): void
    {
        $this->product(['name' => 'Canvas Tote Bag', 'stock' => 4321]);
        $this->product(['name' => 'Engraved Plaque', 'stock' => 0]);

        $this->get('/')->assertOk()
            ->assertSee('<span class="catalog-stock is-in">Available</span>', false)
            ->assertSee('<span class="catalog-stock is-out">Out of stock</span>', false)
            ->assertDontSee('4321')
            ->assertDontSee('4,321');
    }

    public function test_the_buttons_lead_to_the_product_through_sign_in(): void
    {
        $mug = $this->product(['name' => 'White Ceramic Mug', 'is_customizable' => true]);
        $plaque = $this->product(['name' => 'Engraved Plaque']);

        $customizeMug = route('customer.customize.index', ['product_id' => $mug->product_id]);
        $orderPlaque = route('customer.shop', ['product' => $plaque->product_id]);

        $this->get('/')->assertOk()
            ->assertSee('href="' . $customizeMug . '"', false)
            ->assertSee('href="' . $orderPlaque . '"', false)
            // The plaque can't be customized, so it has no Customize button.
            ->assertDontSee('href="' . route('customer.customize.index', ['product_id' => $plaque->product_id]) . '"', false);

        // A guest following either one is asked to sign in first.
        $this->get($customizeMug)->assertRedirect(route('login'));
        $this->get($orderPlaque)->assertRedirect(route('login'));
    }

    public function test_an_order_link_opens_the_shop_on_that_product(): void
    {
        $this->product(['name' => 'Canvas Tote Bag']);
        $plaque = $this->product(['name' => 'Engraved Plaque']);

        $this->actingAs($this->customer())
            ->get(route('customer.shop', ['product' => $plaque->product_id]))
            ->assertOk()
            ->assertSee('Engraved Plaque')
            ->assertDontSee('Canvas Tote Bag')
            ->assertSee('Showing the product you picked on the home page.')
            // Its quick view opens on load.
            ->assertSee('.btn-quick-view[data-id="' . $plaque->product_id . '"]', false);
    }

    public function test_an_order_link_to_a_product_no_longer_sold_says_so(): void
    {
        $gone = $this->product(['name' => 'Defective Keychain', 'status' => 'defective']);

        $this->actingAs($this->customer())
            ->get(route('customer.shop', ['product' => $gone->product_id]))
            ->assertOk()
            ->assertDontSee('Defective Keychain')
            ->assertSee("That product isn't available any more.", false);
    }

    /**
     * What gets ordered most leads: how many orders include a product, then
     * how many units, then the newest. A cancelled order doesn't count.
     */
    public function test_the_most_ordered_products_come_first(): void
    {
        $quiet = $this->product(['name' => 'Quiet Keychain']);
        $favourite = $this->product(['name' => 'Favourite Mug']);
        $bulk = $this->product(['name' => 'Bulk Lanyard']);
        $steady = $this->product(['name' => 'Steady Tote']);
        $dropped = $this->product(['name' => 'Dropped Plaque']);

        // Two orders beat one, however big that one is. One still in
        // progress counts too.
        $this->ordered($favourite);
        $this->ordered($favourite, status: 'pending');
        $this->ordered($bulk, quantity: 100);
        // One order each: more units first.
        $this->ordered($steady, quantity: 3);
        $this->ordered($dropped, quantity: 5, status: 'cancelled');
        $this->ordered($dropped, quantity: 5, status: 'cancelled');

        $this->get('/')->assertOk()->assertSeeInOrder([
            'Favourite Mug', 'Bulk Lanyard', 'Steady Tote',
            // Nothing counted: the newest first.
            'Dropped Plaque', 'Quiet Keychain',
        ]);
    }

    /**
     * Three products and a fourth card, Show more, which leads a guest to
     * Google sign-in for the rest.
     */
    public function test_the_section_opens_on_three_products_and_show_more(): void
    {
        foreach (['First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth'] as $rank => $name) {
            $product = $this->product(['name' => "{$name} Product"]
                + ($name === 'Fourth' ? ['image' => 'products/fourth.jpg'] : []));

            // Six orders for the first, five for the second, and so on.
            foreach (range(1, 6 - $rank) as $_) {
                $this->ordered($product);
            }
        }

        $fourth = Product::where('name', 'Fourth Product')->sole();

        $html = $this->get('/')->assertOk()
            ->assertSeeInOrder(['First Product', 'Second Product', 'Third Product', 'Show more', 'Fourth Product'])
            ->assertSee('3 more products')
            // A guest signs in with Google for the rest.
            ->assertSee('href="' . route('login') . '" id="catalogMore"', false)
            ->assertSee('<span class="catalog-more-signin"><img src="' . asset('img/google-g.svg') . '" alt="" width="16" height="16">Sign in</span>', false)
            // The card peeks at the photos of what it holds back.
            ->assertSeeInOrder(['id="catalogMore"', 'class="catalog-more-thumbs"', e($fourth->image_url), 'Show more'], false)
            ->getContent();

        // Held back, hidden. A category chip can bring one out among its three.
        $this->assertSame(3, preg_match_all('/catalog-item catalog-extra"\s+data-category="[^"]*"\s+hidden/', $html));

        // Someone signed in goes to their own page: the Shop, for a customer.
        $this->actingAs($this->customer())->get('/')
            ->assertSee('href="' . route('customer.shop') . '" id="catalogMore"', false)
            ->assertDontSee('class="catalog-more-signin"', false);
    }

    public function test_four_products_or_fewer_all_show(): void
    {
        foreach (['One', 'Two', 'Three', 'Four'] as $name) {
            $this->product(['name' => "{$name} Product"]);
        }

        $this->get('/')->assertOk()
            ->assertSee('Four Product')
            ->assertDontSee('id="catalogMore"', false)
            ->assertDontSee('catalog-item catalog-extra', false);
    }

    public function test_an_empty_catalogue_says_more_is_coming(): void
    {
        $this->get('/')->assertOk()->assertSee('New products are on the way.');
    }

    public function test_a_signed_in_visitor_is_offered_their_own_page_instead_of_sign_in(): void
    {
        $this->get('/')->assertSee('href="' . route('login') . '"', false);

        $this->actingAs($this->customer())->get('/')
            ->assertSee('Go to Shop')
            ->assertSee('href="' . route('customer.shop') . '"', false)
            ->assertDontSee('Ordering and customizing need a Google sign-in.');
    }
}
