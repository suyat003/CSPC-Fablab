<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderReceipt;
use App\Models\Order;
use App\Models\User;
use App\Models\Product;
use App\Models\OrderItem;

/**
 * A manual check of the mail setup: sends the transaction slip email
 * (Mail\OrderReceipt, with its PDF) to the address given.
 *
 * The order on it is made up and never saved: "Test Customer" buying two
 * test products. It never reads a real order, so no customer's name, phone
 * or items go to whatever address is typed. It uses the mailer MAIL_MAILER
 * picks; with `log` the email is only written to the log.
 *
 * Run by hand: `php artisan test:send-receipt you@example.com`
 * (on the Docker server, `./fablab.sh artisan test:send-receipt ...`).
 */
class TestSendReceipt extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:send-receipt {email : The email address to send the receipt to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test transaction slip email for a made-up order';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');
        $this->info("Sending a test transaction slip for a made-up order to: {$email}");

        try {
            Mail::to($email)->send(new OrderReceipt($this->madeUpOrder($email)));
            $this->info('✅ Receipt email sent successfully!');
        } catch (\Exception $e) {
            $this->error("❌ Failed to send email: " . $e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * An order that exists only here, with nobody's real details. The slip
     * prints its date, and created_at isn't fillable, so it is set on its own
     * rather than passed to new Order([...]), which would drop it.
     */
    private function madeUpOrder(string $email): Order
    {
        $order = new Order([
            'order_number' => 'TEST-ORD-' . rand(1000, 9999),
            'status' => 'approved',
            'payment_method' => Order::METHOD_CASH,
            'total_amount' => 800.00,
        ]);
        $order->created_at = now();

        $order->setRelation('user', new User(['fullname' => 'Test Customer', 'email' => $email]));
        $order->setRelation('orderItems', new Collection([
            $this->madeUpLine('Test Product A', 2, 150.00),
            $this->madeUpLine('Test Product B', 1, 500.00),
        ]));

        return $order;
    }

    private function madeUpLine(string $name, int $quantity, float $price): OrderItem
    {
        $item = new OrderItem(['quantity' => $quantity, 'price' => $price]);
        $item->setRelation('product', new Product(['name' => $name, 'price' => $price]));

        return $item;
    }
}
