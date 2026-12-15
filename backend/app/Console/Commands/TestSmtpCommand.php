<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * A manual check of the mail setup: sends a short plain-text email
 * ("SMTP Connection Test") to the address given, and prints the error if
 * sending fails.
 *
 * Despite the name, it uses whichever mailer MAIL_MAILER picks: with `log`
 * it reports success and the email is only written to the log.
 *
 * Run by hand: `php artisan smtp:test you@example.com`
 * (on the Docker server, `./fablab.sh artisan smtp:test ...`).
 */
class TestSmtpCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'smtp:test {email}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test email to verify SMTP configuration';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');

        $this->info("Sending test email to {$email}...");

        try {
            \Illuminate\Support\Facades\Mail::raw('This is a test email from your Laravel application.', function ($message) use ($email) {
                $message->to($email)
                    ->subject('SMTP Connection Test');
            });

            $this->info('Test email sent successfully!');
        } catch (\Exception $e) {
            $this->error('Failed to send email.');
            $this->error($e->getMessage());
        }
    }
}
