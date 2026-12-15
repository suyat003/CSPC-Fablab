<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderPlaced;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Submitting an order confirms itself to the customer by email as well as
 * the in-app bell. Since ICTU suggestions #11 the confirmation says FabLab
 * sets the final price, and that checking out comes after. An order placed
 * the old way on a Purchase Request got its filing instructions in it.
 */
class OrderPlacedEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::create([
            'fullname' => 'Customer', 'email' => 'c@example.test', 'password' => 'password',
            'role' => 'customer', 'contact_number' => '09123456789', 'phone_verified' => true,
        ]);

        $category = Category::create(['name' => 'Mugs', 'description' => 'x']);

        $this->product = Product::create([
            'name' => 'Mug', 'sku' => 'MG-1', 'category_id' => $category->category_id,
            'price' => 100, 'stock' => 20, 'is_customizable' => false,
        ]);
    }

    /** Submit two mugs for approval, as the cart does. */
    private function submit(array $fields = []): Order
    {
        Sanctum::actingAs($this->customer);

        $line = CartItem::create([
            'user_id' => $this->customer->id,
            'product_id' => $this->product->product_id,
            'quantity' => 2,
            'price' => 100,
        ]);

        $this->post(route('customer.cart.submit'), $fields + [
            'selected_items' => [(string) $line->cart_item_id],
        ]);

        return Order::latest('order_id')->first();
    }

    public function test_submitting_emails_the_customer_a_confirmation(): void
    {
        Notification::fake();

        $this->submit();

        Notification::assertSentTo(
            $this->customer,
            OrderPlaced::class,
            fn ($notification, $channels) => in_array('mail', $channels, true)
                && in_array('database', $channels, true)
        );
    }

    public function test_the_confirmation_lists_the_items_and_says_the_price_comes_next(): void
    {
        $order = $this->submit();

        $mail = (new OrderPlaced($order))->toMail($this->customer);
        $html = view($mail->view, $mail->viewData)->render();

        $this->assertStringContainsString("Order {$order->order_number} - Received", $mail->subject);
        $this->assertStringContainsString('Mug', $html);
        $this->assertStringContainsString('200.00', $html);
        $this->assertStringContainsString('sets the final price', $html);
        $this->assertStringContainsString('check', $html);
        $this->assertStringNotContainsString('transaction slip', $html);
    }

    /** An order placed the old way on a Purchase Request carried the filing instructions. */
    public function test_an_old_style_pr_confirmation_carries_the_filing_instructions(): void
    {
        config(['fablab.procurement_email' => 'procurement@example.test']);

        $order = Order::create([
            'order_number' => 'ORDR-20261101-0001', 'user_id' => $this->customer->id, 'status' => 'awaiting_pr',
            'payment_method' => Order::METHOD_PR, 'office' => 'Registrar', 'total_amount' => 200,
            'pr_deadline' => now()->setDate(2026, 11, 8),
        ]);

        $mail = (new OrderPlaced($order))->toMail($this->customer);
        $html = view($mail->view, $mail->viewData)->render();

        $this->assertStringContainsString('procurement@example.test', $html);
        $this->assertStringContainsString('8 Nov 2026', $html);
    }

    /**
     * The Settings switch is about the in-app bell. The confirmation email
     * follows what the customer ticked when submitting.
     */
    public function test_turning_notifications_off_silences_the_bell_but_not_the_confirmation_email(): void
    {
        Notification::fake();

        $this->customer->update(['notifications_enabled' => false]);

        $this->submit();

        Notification::assertSentTo(
            $this->customer,
            OrderPlaced::class,
            fn ($notification, $channels) => $channels === ['mail']
        );
    }

    public function test_with_the_bell_off_and_email_unticked_nothing_is_sent(): void
    {
        Notification::fake();

        $this->customer->update(['notifications_enabled' => false]);

        $this->submit(['notify_email' => 0, 'notify_sms' => 0]);

        $this->assertSame(1, Order::count());
        Notification::assertNotSentTo($this->customer, OrderPlaced::class);
    }
}
