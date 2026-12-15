<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesGoogleSignIn;
use Tests\TestCase;

/**
 * ICTU: "required daw doon mag log in bago maka customize". The customizer
 * has always been behind sign-in. What this covers is the way back: a guest
 * who clicks Customize on the landing page's catalogue signs in with Google
 * and should land in the studio for that product. A first sign-in stops for
 * a phone number and its code on the way, and both can be skipped, so every
 * one of those exits has to carry on to the page, not to the shop.
 */
class SignInBeforeCustomizingTest extends TestCase
{
    use FakesGoogleSignIn;
    use RefreshDatabase;

    private function customizerForAMug(): string
    {
        $category = Category::create(['name' => 'Merchandise', 'description' => 'Test category']);
        $mug = Product::create([
            'sku' => 'MUG-001', 'name' => 'White Ceramic Mug 11oz', 'price' => 85, 'stock' => 10, 'unit' => 'pcs',
            'category_id' => $category->category_id, 'status' => 'active', 'is_customizable' => true,
            'low_stock_threshold' => 2,
        ]);

        return route('customer.customize.index', ['product_id' => $mug->product_id]);
    }

    /** Texts go nowhere; the code is read back off the account. */
    private function fakeTexts(): void
    {
        $this->mock(SmsService::class, fn ($mock) => $mock->shouldReceive('send')->andReturn(true));
    }

    public function test_a_guest_opening_the_customizer_is_asked_to_sign_in(): void
    {
        $customizer = $this->customizerForAMug();

        $this->get($customizer)->assertRedirect(route('login'));
        $this->assertSame($customizer, session('url.intended'));
    }

    public function test_a_returning_customer_goes_straight_back_to_the_customizer(): void
    {
        User::create([
            'fullname' => 'Maria Santos', 'email' => 'maria.santos@my.cspc.edu.ph', 'password' => null, 'role' => 'customer',
            'contact_number' => '09171234567', 'phone_verified' => true, 'email_verified_at' => now(),
        ]);
        $customizer = $this->customizerForAMug();

        $this->get($customizer);
        $this->returnFromGoogle('maria.santos@my.cspc.edu.ph')->assertRedirect($customizer);
        $this->get($customizer)->assertOk();
    }

    public function test_a_first_time_customer_who_skips_the_phone_prompt_reaches_the_customizer(): void
    {
        $customizer = $this->customizerForAMug();

        $this->get($customizer);
        $this->returnFromGoogle('new.customer@my.cspc.edu.ph')->assertRedirect(route('profile.complete'));

        $this->get(route('profile.complete'))->assertOk()
            ->assertSee('href="' . route('auth.continue') . '"', false);
        $this->get(route('auth.continue'))->assertRedirect($customizer);
        $this->get($customizer)->assertOk();
    }

    public function test_a_first_time_customer_who_verifies_their_phone_reaches_the_customizer(): void
    {
        $this->fakeTexts();
        $customizer = $this->customizerForAMug();

        $this->get($customizer);
        $this->returnFromGoogle('new.customer@my.cspc.edu.ph')->assertRedirect(route('profile.complete'));
        $this->post(route('profile.complete.store'), ['contact_number' => '09171234567'])
            ->assertRedirect(route('verify.code'));

        $code = User::where('email', 'new.customer@my.cspc.edu.ph')->value('phone_verification_code');
        $this->post(route('verify.code.submit'), ['otp' => $code])->assertRedirect($customizer);
    }

    public function test_a_first_time_customer_who_skips_the_code_reaches_the_customizer(): void
    {
        $this->fakeTexts();
        $customizer = $this->customizerForAMug();

        $this->get($customizer);
        $this->returnFromGoogle('new.customer@my.cspc.edu.ph');
        $this->post(route('profile.complete.store'), ['contact_number' => '09171234567']);

        $this->get(route('verify.code'))->assertOk()
            ->assertSee('href="' . route('auth.continue') . '"', false);
        $this->get(route('auth.continue'))->assertRedirect($customizer);
    }

    /** The page is used once: a later skip or code goes home as before. */
    public function test_without_a_page_waiting_the_steps_end_on_the_shop(): void
    {
        $this->fakeTexts();

        $this->returnFromGoogle('new.customer@my.cspc.edu.ph')->assertRedirect(route('profile.complete'));
        $this->get(route('auth.continue'))->assertRedirect(route('customer.shop'));

        $this->post(route('profile.complete.store'), ['contact_number' => '09171234567']);
        $code = User::where('email', 'new.customer@my.cspc.edu.ph')->value('phone_verification_code');
        $this->post(route('verify.code.submit'), ['otp' => $code])->assertRedirect(route('customer.shop'));
    }
}
