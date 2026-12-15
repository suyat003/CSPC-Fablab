<?php

namespace Tests\Feature;

use App\Mail\OrderReceipt;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * test:send-receipt checks the mail setup by sending a transaction slip to
 * whatever address is typed. On a live server that must never be a real
 * customer's slip, so the order is always made up, and its slip has to
 * render: it prints the order's date.
 */
class TestSendReceiptCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Carbon::setTestNow('2026-12-06 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_never_sends_a_real_customers_order(): void
    {
        $customer = User::create([
            'fullname' => 'Maria Santos', 'email' => 'maria@example.test', 'password' => 'password',
            'role' => 'customer', 'contact_number' => '09171234567', 'phone_verified' => true,
        ]);
        $real = Order::create([
            'order_number' => 'ORDR-20261206-0001', 'user_id' => $customer->id,
            'status' => 'approved', 'total_amount' => 999,
        ]);

        $this->artisan('test:send-receipt', ['email' => 'me@example.test'])->assertSuccessful();

        Mail::assertSentCount(1);
        Mail::assertSent(OrderReceipt::class, fn (OrderReceipt $mail) => $mail->hasTo('me@example.test')
            && ! $mail->order->exists
            && $mail->order->order_number !== $real->order_number
            && $mail->order->user->fullname === 'Test Customer'
            && $mail->order->user->contact_number === null);

        $this->assertSame(1, Order::count(), 'the made-up order is not saved');
    }

    public function test_the_made_up_slip_renders_with_its_date(): void
    {
        $this->artisan('test:send-receipt', ['email' => 'me@example.test'])->assertSuccessful();

        Mail::assertSent(OrderReceipt::class, function (OrderReceipt $mail) {
            $slip = view('emails.orders.transaction-slip', ['order' => $mail->order])->render();

            return str_contains($slip, 'Dec 06, 2026 10:00 AM')
                && str_contains($slip, 'Test Product A')
                && str_contains($mail->render(), 'Hello Test Customer')
                && count($mail->attachments()) === 1;
        });
    }
}
