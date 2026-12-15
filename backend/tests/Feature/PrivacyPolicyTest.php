<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\TestCase;

/**
 * ICTU: "PRIVACY POLICY - dapat daw kagaya sa profiling na may note na
 * privacy policy." The sign-in page carries a privacy note, said before
 * anything is collected, and links to the policy itself.
 */
class PrivacyPolicyTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    use RefreshDatabase;

    public function test_anyone_can_read_the_policy(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Data Privacy Act of 2012')
            ->assertSee('National Privacy Commission')
            // What leaves the site, and to whom.
            ->assertSee('Google')
            ->assertSee('UniSMS');
    }

    public function test_it_names_the_privacy_contact_or_falls_back_to_the_mail_sender(): void
    {
        config([
            'fablab.privacy_email' => 'dpo@cspc.edu.ph',
            'fablab.contact_email' => null,
            'mail.from.address' => 'noreply@example.test',
        ]);
        $this->get('/privacy-policy')->assertSee('mailto:dpo@cspc.edu.ph', false);

        config(['fablab.privacy_email' => null]);
        $this->get('/privacy-policy')->assertSee('mailto:noreply@example.test', false);

        // With none of them, it still says where to go, and links nowhere.
        config(['mail.from.address' => null]);
        $this->get('/privacy-policy')->assertOk()->assertDontSee('mailto:', false)->assertSee('visit the FabLab at CSPC');
    }

    public function test_the_sign_in_page_carries_the_note_and_links_to_the_policy(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('By continuing, you agree')
            ->assertSee('RA 10173')
            ->assertSee('href="' . route('privacy') . '"', false);
    }

    public function test_the_landing_page_and_the_phone_prompt_link_to_it(): void
    {
        $this->acceptPrivacyPolicy()->get('/')->assertOk()->assertSee('href="' . route('privacy') . '"', false);

        Sanctum::actingAs(User::create([
            'fullname' => 'New Customer', 'email' => 'new@gmail.com', 'password' => null,
            'role' => 'customer', 'contact_number' => '', 'email_verified_at' => now(),
        ]));

        $this->get('/complete-profile')->assertOk()->assertSee('href="' . route('privacy') . '"', false);
    }
}
