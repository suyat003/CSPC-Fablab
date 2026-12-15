<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\TestCase;

/**
 * The landing page came from a website template, and still carried its
 * made-up details: an address, emails and US phone number, a message form
 * and a newsletter form that sent nothing, social icons and a Watch Demo
 * button that went nowhere, and promises of fast delivery worldwide. It
 * now shows the FabLab at CSPC plus whatever contact details are set in
 * .env, and leaves out the ones that aren't. These keep it that way.
 */
class LandingTemplateLeftoversTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A visitor sees the landing page once they've accepted the Privacy Policy.
        $this->acceptPrivacyPolicy();

        config([
            'fablab.contact_email' => null,
            'fablab.contact_phone' => null,
            'fablab.office_hours' => null,
            'fablab.facebook_url' => null,
        ]);
    }

    public function test_the_templates_made_up_details_and_dead_form_are_gone(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('ims-v2.com')
            ->assertDontSee('123 Business Avenue')
            ->assertDontSee('(555)')
            ->assertDontSee('Send Message')
            ->assertSee('Camarines Sur Polytechnic Colleges')
            ->assertSee('Nabua, Camarines Sur');
    }

    public function test_a_contact_detail_shows_only_once_it_is_set(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('mailto:', false)
            ->assertDontSee('tel:', false)
            ->assertDontSee('Message us on Facebook');

        config([
            'fablab.contact_email' => 'fablab@cspc.edu.ph',
            'fablab.contact_phone' => '0917 123 4567',
            'fablab.office_hours' => 'Mon-Fri, 8:00 AM - 5:00 PM',
            'fablab.facebook_url' => 'https://www.facebook.com/cspcfablab',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('href="mailto:fablab@cspc.edu.ph"', false)
            ->assertSee('href="tel:09171234567"', false)
            ->assertSee('0917 123 4567')
            ->assertSee('Mon-Fri, 8:00 AM - 5:00 PM')
            ->assertSee('href="https://www.facebook.com/cspcfablab"', false);
    }

    /**
     * The footer had the template's social icons linking nowhere, a
     * newsletter form that sent nothing, and a blurb about inventory
     * software. Only a Facebook page the FabLab has is linked now.
     */
    public function test_the_footer_has_no_dead_links_or_forms(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('class="social-btn"', false)
            ->assertDontSee('Subscribe')
            ->assertDontSee('inventory management')
            ->assertSee('Order Online')
            ->assertSee('Sign in with Google');

        config(['fablab.facebook_url' => 'https://www.facebook.com/cspcfablab']);

        $this->get('/')->assertSee('aria-label="The FabLab on Facebook"', false);
    }

    /**
     * A personal order is picked up at the FabLab and an office order is
     * delivered; nothing ships worldwide, and nothing is "100% secure".
     */
    public function test_the_hero_and_about_promise_only_what_the_fablab_does(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('href="#demo"', false)
            ->assertDontSee('Watch Demo')
            ->assertDontSee('Fast Delivery')
            ->assertDontSee('shipping')
            ->assertDontSee('100% Secure')
            ->assertSee('Pickup or Delivery')
            ->assertSee('have it delivered if your office ordered through Procurement')
            ->assertSee('Secure sign-in');
    }

    /** The Facebook address goes into a link, so only an https page is used. */
    public function test_a_facebook_address_that_isnt_an_https_page_is_left_out(): void
    {
        config(['fablab.facebook_url' => 'javascript:alert(1)']);

        $this->get('/')->assertOk()
            ->assertDontSee('javascript:alert(1)', false)
            ->assertDontSee('Message us on Facebook');
    }

    public function test_order_questions_lead_to_my_orders(): void
    {
        $this->get('/')->assertSee('Sign in to see your orders')
            ->assertSee('href="' . route('customer.orders.index') . '"', false);

        // A guest is asked to sign in first.
        $this->get(route('customer.orders.index'))->assertRedirect(route('login'));

        $customer = User::create([
            'fullname' => 'Maria Santos', 'email' => 'maria@my.cspc.edu.ph', 'password' => null,
            'role' => 'customer', 'contact_number' => '09171234567', 'phone_verified' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($customer)->get('/')->assertSee('Open My Orders');
    }

    /** With no privacy address of its own, the policy gives the FabLab's contact email. */
    public function test_the_privacy_policy_falls_back_to_the_contact_email(): void
    {
        config(['fablab.privacy_email' => null, 'fablab.contact_email' => 'fablab@cspc.edu.ph']);

        $this->get('/privacy-policy')->assertOk()->assertSee('href="mailto:fablab@cspc.edu.ph"', false);
    }
}
