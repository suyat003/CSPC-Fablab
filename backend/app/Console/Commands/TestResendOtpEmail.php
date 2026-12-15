<?php

namespace App\Console\Commands;

use App\Support\PhoneVerification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * A manual check of the mail setup: sends one copy of the email with a new
 * verification code, as when someone asks for their code again by email
 * (Auth\OtpController::resend(), through Support\PhoneVerification::send()).
 *
 * Same subject and wording, with a random code printed on screen. Nothing
 * is saved, so the code can't be entered anywhere: this only shows that
 * the email goes out. It uses the mailer MAIL_MAILER picks; with `log` the
 * email is only written to the log.
 *
 * Run by hand: `php artisan test:resend-otp-email you@example.com`
 * (on the Docker server, `./fablab.sh artisan test:resend-otp-email ...`).
 */
class TestResendOtpEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:resend-otp-email {email : The email address to send the new code to}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test copy of the "resend code" email (OtpController::resend, email mode)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');

        // Mirrors the message Support\PhoneVerification::send() writes.
        // Nothing is written to the database: this only proves the mail leg
        // of the flow works.
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $message = "Your FABLAB OTP code is {$otp} for account verification. Please do not share. Expires in " . PhoneVerification::MINUTES . ' minutes.';

        $this->info("Sending resent verification code to {$email}...");
        $this->line("Subject: FABLAB Verification Code");
        $this->line("Code:    {$otp}");

        try {
            Mail::raw($message, function ($mail) use ($email) {
                $mail->to($email)
                    ->subject('FABLAB Verification Code');
            });

            $this->info('✅ Resend-code email sent successfully!');
        } catch (\Exception $e) {
            $this->error('❌ Failed to send email: ' . $e->getMessage());
        }
    }
}
