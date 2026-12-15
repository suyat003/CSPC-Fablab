<?php

namespace Tests\Feature;

use App\Mail\OrderReceipt;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\CustomerOrderUpdate;
use App\Notifications\OrderPriced;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * ICTU suggestions #11 and #12: FabLab sets the final price before the
 * customer checks out.
 *
 * The cart submits an order for approval (pending, at the estimate, holding
 * its stock). The admin's review sets the final price and reserves the
 * materials, and the customer is told by the bell, plus email and SMS as
 * they chose (Ready for Checkout). They then check out from My Orders,
 * choosing PAXS or a Purchase Request, or decline; an unanswered price lapses
 * after fablab.checkout_days. Orders placed before keep their old path.
 */
class PriceFirstCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private User $staff;
    private Product $product;
    private RawMaterial $material;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->customer = $this->user('customer', 'c@example.test');
        $this->admin = $this->user('admin', 'a@example.test');
        $this->staff = $this->user('staff', 's@example.test');

        $supplier = Supplier::create(['name' => 'Supplier', 'email' => 'sup@example.test']);
        $category = Category::create(['name' => 'Shirts', 'description' => 'x']);

        $this->product = Product::create([
            'sku' => 'SH-1', 'name' => 'Shirt', 'price' => 100, 'stock' => 20, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'low_stock_threshold' => 2,
        ]);

        // One shirt takes 3 m of fabric.
        $this->material = RawMaterial::create([
            'name' => 'Fabric', 'supplier_id' => $supplier->supplier_id, 'cost_per_unit' => 10,
            'stock_quantity' => 100, 'low_stock_threshold' => 5, 'unit' => 'm',
        ]);
        $this->product->rawMaterials()->attach($this->material->raw_material_id, ['quantity_required' => 3]);
    }

    // ---------------------------------------------------------------- submit

    public function test_submitting_holds_the_stock_and_waits_for_the_price(): void
    {
        $order = $this->submit();

        $this->assertSame('pending', $order->status);
        $this->assertTrue($order->isPriceFirst());
        $this->assertSame('At checkout', $order->channel_label);
        $this->assertSame(18, $this->product->refresh()->stock, 'the items are held');
        $this->assertSame(100.0, (float) $this->material->refresh()->stock_quantity, 'nothing reserved before the price');
        $this->assertSame(0, CartItem::count());
        $this->assertSame(1, $this->admin->notifications()->count(), 'an order to price');
    }

    // ------------------------------------------------------- setting the price

    public function test_setting_the_price_reserves_the_materials_and_waits_for_the_customer(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $order = $this->priced();

        $this->assertSame('price_set', $order->status);
        $this->assertSame('Ready for Checkout', Order::statusLabel($order->status));
        $this->assertSame('2026-12-08 23:59:59', $order->checkout_deadline->toDateTimeString());
        $this->assertSame(94.0, (float) $this->material->refresh()->stock_quantity);
        $this->assertTrue($order->priceIsConfirmed());
        Mail::assertNotSent(OrderReceipt::class, 'no slip before the customer chooses PAXS');
    }

    public function test_the_window_is_the_configured_number_of_days(): void
    {
        config(['fablab.checkout_days' => 3]);
        Carbon::setTestNow('2026-12-01 10:00:00');

        $this->assertSame('2026-12-04', $this->priced()->checkout_deadline->toDateString());
    }

    public function test_the_admin_can_set_a_different_price(): void
    {
        $order = $this->submit();
        $item = $order->orderItems()->first();

        $this->price($order, [$item->order_item_id => 130]);

        $order->refresh();
        $this->assertSame('price_set', $order->status);
        $this->assertSame(260.0, (float) $order->total_amount);
        $this->assertSame(200.0, $order->estimatedTotal());
    }

    /** ICTU suggestions #12: the bell always, email and SMS as they chose. */
    public function test_the_customer_is_told_the_final_price(): void
    {
        Notification::fake();

        $order = $this->submit(fields: ['notify_email' => 1, 'notify_sms' => 1]);
        $this->price($order);

        Notification::assertSentTo($this->customer, OrderPriced::class, function ($notification, $channels) {
            return in_array('database', $channels, true)
                && in_array('mail', $channels, true)
                && in_array(SmsChannel::class, $channels, true);
        });
    }

    public function test_the_price_notice_follows_an_email_only_choice(): void
    {
        Notification::fake();

        $order = $this->submit(fields: ['notify_email' => 1, 'notify_sms' => 0]);
        $this->price($order);

        Notification::assertSentTo($this->customer, OrderPriced::class,
            fn ($notification, $channels) => $channels === ['database', 'mail']);
    }

    public function test_the_bell_and_email_say_the_price_and_the_deadline(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $order = $this->submit();
        $item = $order->orderItems()->first();
        $this->price($order, [$item->order_item_id => 130]);

        $bell = $this->customer->notifications()->get()
            ->first(fn ($n) => str_contains($n->data['title'] ?? '', 'ready for checkout'));
        $this->assertNotNull($bell);
        $this->assertStringContainsString('₱260.00', $bell->data['body']);
        $this->assertStringContainsString('your estimate was ₱200.00', $bell->data['body']);
        $this->assertStringContainsString('8 Dec 2026', $bell->data['body']);

        $mail = (new OrderPriced($order->refresh()))->toMail($this->customer);
        $html = view($mail->view, $mail->viewData)->render();
        $this->assertStringContainsString('260.00', $html);
        $this->assertStringContainsString('8 Dec 2026', $html);
        $this->assertStringContainsString('Check Out', $html);
    }

    // --------------------------------------------------------------- checkout

    public function test_checking_out_at_paxs_approves_it_and_emails_the_slip(): void
    {
        $order = $this->priced();

        $this->checkout($order, ['payment_method' => Order::METHOD_CASH])->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('approved', $order->status);
        $this->assertNotNull($order->checked_out_at);
        $this->assertSame('PAXS', $order->channel_label);
        $this->assertTrue($order->isAwaitingPayment());
        Mail::assertSent(OrderReceipt::class);
        $this->assertTrue($this->admin->notifications()->get()
            ->contains(fn ($n) => $n->type === CustomerOrderUpdate::class && str_contains($n->data['body'], 'PAXS')));
    }

    public function test_the_slip_is_not_emailed_when_email_was_unticked(): void
    {
        $order = $this->priced(fields: ['notify_email' => 0]);

        $this->checkout($order, ['payment_method' => Order::METHOD_CASH]);

        $this->assertSame('approved', $order->refresh()->status);
        Mail::assertNotSent(OrderReceipt::class);
    }

    public function test_checking_out_on_a_pr_waits_for_the_number_and_keeps_the_materials(): void
    {
        $order = $this->priced();

        $this->checkout($order, ['payment_method' => Order::METHOD_PR, 'office' => 'Office of the Registrar'])
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('awaiting_pr', $order->status);
        $this->assertNotNull($order->pr_deadline);
        $this->assertTrue($order->hasMaterialsCommitted());
        $this->assertTrue($order->priceIsConfirmed());
        $this->assertSame(94.0, (float) $this->material->refresh()->stock_quantity);
    }

    public function test_a_lapsed_price_cannot_be_checked_out(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $order = $this->priced();

        Carbon::setTestNow('2026-12-10 09:00:00');
        $this->checkout($order, ['payment_method' => Order::METHOD_CASH])->assertSessionHas('error');

        $this->assertSame('price_set', $order->refresh()->status);
    }

    public function test_only_a_priced_order_is_checked_out_or_declined(): void
    {
        $order = $this->submit();

        $this->checkout($order, ['payment_method' => Order::METHOD_CASH])->assertSessionHas('error');
        $this->post(route('customer.orders.decline', $order->order_id))->assertSessionHas('error');

        $this->assertSame('pending', $order->refresh()->status);
    }

    public function test_one_customer_cannot_answer_anothers_price(): void
    {
        $order = $this->priced();

        Sanctum::actingAs($this->user('customer', 'other@example.test'));
        $this->post(route('customer.orders.checkout', $order->order_id), ['payment_method' => Order::METHOD_CASH])
            ->assertNotFound();
        $this->post(route('customer.orders.decline', $order->order_id))->assertNotFound();

        $this->assertSame('price_set', $order->refresh()->status);
    }

    // ----------------------------------------------------------------- decline

    public function test_declining_cancels_it_and_gives_everything_back(): void
    {
        $order = $this->priced();

        Sanctum::actingAs($this->customer);
        $this->post(route('customer.orders.decline', $order->order_id))->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('Declined by the customer at the final price of ₱200.00.', $order->reason);
        $this->assertSame(20, $this->product->refresh()->stock);
        $this->assertSame(100.0, (float) $this->material->refresh()->stock_quantity);
        $this->assertTrue($this->admin->notifications()->get()
            ->contains(fn ($n) => str_contains($n->data['body'], 'declined')));
    }

    // ------------------------------------------------------------ the sweep

    public function test_the_sweep_closes_a_lapsed_price_and_gives_everything_back(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $order = $this->priced();

        Carbon::setTestNow('2026-12-09 00:20:00');
        $this->artisan('orders:close-unclaimed-prices')->assertSuccessful();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('Not checked out before the checkout window closed on 8 Dec 2026.', $order->reason);
        $this->assertSame(20, $this->product->refresh()->stock);
        $this->assertSame(100.0, (float) $this->material->refresh()->stock_quantity);
        $this->assertTrue($this->customer->notifications()->get()
            ->contains(fn ($n) => str_contains($n->data['body'] ?? '', 'Cancelled')));
    }

    public function test_the_sweep_leaves_a_live_price_alone_and_a_dry_run_changes_nothing(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');
        $order = $this->priced();

        Carbon::setTestNow('2026-12-08 22:00:00');
        $this->artisan('orders:close-unclaimed-prices')->assertSuccessful();
        $this->assertSame('price_set', $order->refresh()->status);

        Carbon::setTestNow('2026-12-09 01:00:00');
        $this->artisan('orders:close-unclaimed-prices', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame('price_set', $order->refresh()->status);
        $this->assertSame(94.0, (float) $this->material->refresh()->stock_quantity);
    }

    // ------------------------------------------------ other ways it is called off

    public function test_the_admin_can_cancel_a_priced_order(): void
    {
        $order = $this->priced();

        Sanctum::actingAs($this->admin);
        $this->post(route('admin.orders.cancel', $order->order_id), ['reason' => 'Machine down.'])
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame(20, $this->product->refresh()->stock);
        $this->assertSame(100.0, (float) $this->material->refresh()->stock_quantity);
    }

    public function test_closing_a_priced_pr_order_gives_its_materials_back(): void
    {
        $order = $this->priced();
        $this->checkout($order, ['payment_method' => Order::METHOD_PR, 'office' => 'Registrar']);

        Sanctum::actingAs($this->admin);
        $this->post(route('admin.orders.closePr', $order->order_id), ['reason' => 'No PR came.']);

        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame(20, $this->product->refresh()->stock);
        $this->assertSame(100.0, (float) $this->material->refresh()->stock_quantity);
    }

    public function test_the_customer_dropping_a_priced_pr_order_gives_its_materials_back(): void
    {
        $order = $this->priced();
        $this->checkout($order, ['payment_method' => Order::METHOD_PR, 'office' => 'Registrar']);

        Sanctum::actingAs($this->customer);
        $this->post(route('customer.orders.cancel', $order->order_id));

        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertSame(20, $this->product->refresh()->stock);
        $this->assertSame(100.0, (float) $this->material->refresh()->stock_quantity);
    }

    public function test_staff_and_admins_hear_when_the_customer_cancels(): void
    {
        $order = $this->submit();

        Sanctum::actingAs($this->customer);
        $this->post(route('customer.orders.cancel', $order->order_id))->assertSessionHas('success');

        $this->assertSame('cancelled', $order->refresh()->status);

        foreach ([$this->admin, $this->staff] as $member) {
            $notice = $member->notifications()->where('type', CustomerOrderUpdate::class)->sole();

            $this->assertSame("Order {$order->order_number}", $notice->data['title']);
            $this->assertSame('Customer cancelled the order while it was awaiting review. Its stock is returned.', $notice->data['body']);
        }

        $this->assertSame(0, $this->customer->notifications()->where('type', CustomerOrderUpdate::class)->count());
    }

    public function test_they_hear_too_when_an_order_waiting_on_its_pr_number_is_cancelled(): void
    {
        $order = $this->priced();
        $this->checkout($order, ['payment_method' => Order::METHOD_PR, 'office' => 'Registrar']);

        Sanctum::actingAs($this->customer);
        $this->post(route('customer.orders.cancel', $order->order_id))->assertSessionHas('success');

        $this->assertTrue($this->admin->notifications()->get()->contains(fn ($notice) => $notice->type === CustomerOrderUpdate::class
            && $notice->data['body'] === 'Customer cancelled the order while it was waiting on its PR number. Its stock is returned.'));
    }

    // ------------------------------------------------------- old-style orders

    /** An order placed before prices came first chose how to pay already. */
    public function test_review_still_approves_an_old_style_order(): void
    {
        $order = Order::create([
            'order_number' => 'ORDR-20261101-0001', 'user_id' => $this->customer->id, 'status' => 'pending',
            'payment_method' => Order::METHOD_CASH, 'total_amount' => 200,
        ]);
        OrderItem::create(['order_id' => $order->order_id, 'product_id' => $this->product->product_id, 'quantity' => 2, 'price' => 100]);

        $this->price($order);

        $this->assertSame('approved', $order->refresh()->status);
        $this->assertNull($order->checkout_deadline);
        Mail::assertSent(OrderReceipt::class);
    }

    // ------------------------------------------------------------- the screens

    public function test_my_orders_offers_check_out_and_decline(): void
    {
        $order = $this->priced();

        Sanctum::actingAs($this->customer);
        $this->get(route('customer.orders.index'))->assertOk()
            ->assertSee('Ready for Checkout')
            ->assertSee('Final Price Set - Action Required')
            ->assertSee(route('customer.orders.checkout', $order->order_id), false)
            ->assertSee(route('customer.orders.decline', $order->order_id), false);
    }

    public function test_the_admin_and_staff_lists_show_a_priced_order(): void
    {
        $this->priced();

        Sanctum::actingAs($this->admin);
        $this->get(route('admin.orders.index'))->assertOk()->assertSee('Ready for Checkout');

        // Staff have nothing to do but wait, and the row says so.
        Sanctum::actingAs($this->staff);
        $this->get(route('staff.orders.index'))->assertOk()
            ->assertSee('Ready for Checkout')
            ->assertSee('Awaiting checkout');
    }

    public function test_the_review_offers_to_set_the_final_price(): void
    {
        $this->submit();

        Sanctum::actingAs($this->admin);
        $this->get(route('admin.orders.index'))->assertOk()
            ->assertSee('Set Final Price')
            ->assertSee('setReviewFlow(!!order.price_first)', false);
    }

    public function test_the_cart_submits_for_approval_and_asks_nothing_about_paying(): void
    {
        Sanctum::actingAs($this->customer);
        CartItem::create(['user_id' => $this->customer->id, 'product_id' => $this->product->product_id, 'quantity' => 1, 'price' => 100]);

        $this->get(route('customer.cart.index'))->assertOk()
            ->assertSee('Submit for Approval')
            ->assertSee('How should we update you?')
            ->assertDontSee('How are you paying?')
            ->assertDontSee('Who is this order for?');
    }

    // ----------------------------------------------------------------- helpers

    private function user(string $role, string $email): User
    {
        return User::create([
            'fullname' => ucfirst($role), 'email' => $email, 'password' => null,
            'role' => $role, 'contact_number' => '09171234567', 'phone_verified' => true,
            'email_verified_at' => now(), 'notifications_enabled' => true,
        ]);
    }

    /** Submit shirts for approval from the cart, as the cart page does. */
    private function submit(int $quantity = 2, array $fields = []): Order
    {
        Sanctum::actingAs($this->customer);

        $line = CartItem::create([
            'user_id' => $this->customer->id, 'product_id' => $this->product->product_id,
            'quantity' => $quantity, 'price' => 100,
        ]);

        $this->post(route('customer.cart.submit'), $fields + ['selected_items' => [$line->lineKey()]]);

        return Order::latest('order_id')->first();
    }

    /** The admin's review, approving: for a submitted order, that sets the price. */
    private function price(Order $order, array $confirmedPrices = []): void
    {
        Sanctum::actingAs($this->admin);

        $this->post(route('admin.orders.review', $order->order_id), [
            'status' => 'approved',
            'confirmed_prices' => $confirmedPrices,
        ]);
    }

    private function priced(array $fields = []): Order
    {
        $order = $this->submit(fields: $fields);
        $this->price($order);

        return $order->refresh();
    }

    private function checkout(Order $order, array $answers): \Illuminate\Testing\TestResponse
    {
        Sanctum::actingAs($this->customer);

        return $this->post(route('customer.orders.checkout', $order->order_id), $answers);
    }
}
