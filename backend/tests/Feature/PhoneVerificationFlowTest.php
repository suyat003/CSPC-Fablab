<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The panel: "Add phone number verification."
 *
 * The code could once be skipped by typing a page's address, and a number
 * changed later was never checked. Now every page needs a verified phone or
 * email, and a new number must prove it gets texts before it replaces a
 * verified one. Sign-in is by Google only, which confirms the email, so the
 * gate matters for accounts from before that; the number checks matter to
 * everyone.
 */
class PhoneVerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{0: string, 1: string}> */
    private array $texts = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(SmsService::class, function ($mock) {
            $mock->shouldReceive('send')->andReturnUsing(function ($to, $message) {
                $this->texts[] = [$to, $message];

                return true;
            });
        });
    }

    // ------------------------------------------------------------ the gate

    public function test_an_account_that_verified_nothing_cannot_skip_the_code(): void
    {
        Sanctum::actingAs($this->customer(['phone_verified' => false]));

        $this->get(route('customer.shop'))->assertRedirect(route('verify.code'));
        $this->getJson(route('customer.cart.count'))->assertForbidden();
        $this->post(route('customer.cart.add'), ['product_id' => 1])->assertForbidden();

        // The way out stays open.
        $this->get(route('verify.code'))->assertOk();
    }

    public function test_either_channel_lets_the_account_in(): void
    {
        Sanctum::actingAs($this->customer(['phone_verified' => false, 'email_verified_at' => now()]));
        $this->get(route('customer.shop'))->assertOk();

        Sanctum::actingAs($this->customer(['email' => 'p@example.test', 'phone_verified' => true]));
        $this->get(route('customer.shop'))->assertOk();
    }

    // --------------------------------------------------------- the channel

    public function test_a_texted_code_confirms_the_phone_whatever_the_form_says(): void
    {
        $user = $this->customer(['phone_verified' => false]);
        Sanctum::actingAs($user);

        $this->post(route('verify.code.resend'), ['verification_mode' => 'sms'])->assertRedirect(route('verify.code'));
        $user->refresh();

        $this->post('/verify-code', ['otp' => $user->phone_verification_code, 'verification_mode' => 'email'])
            ->assertRedirect(route('customer.shop'));

        $user->refresh();
        $this->assertTrue((bool) $user->phone_verified);
        $this->assertNull($user->email_verified_at, 'The code never went to the email.');
    }

    public function test_an_unverified_account_can_switch_to_the_other_channel(): void
    {
        Sanctum::actingAs($this->customer(['phone_verified' => false]));

        $this->withSession(['verification_channel' => 'sms'])
            ->get(route('verify.code'))
            ->assertOk()
            ->assertSee('Email the code to me instead');
    }

    // ------------------------------------------------- changing the number

    public function test_a_verified_number_stays_until_the_new_one_is_proven(): void
    {
        $user = $this->customer(['contact_number' => '09170000001', 'phone_verified' => true]);
        Sanctum::actingAs($user);

        $this->put(route('customer.profile.update'), $this->profile(['contact_number' => '09170000002']))
            ->assertRedirect(route('verify.code'));

        $user->refresh();
        $this->assertSame('09170000001', $user->contact_number, 'Not swapped before the new number proves itself.');
        $this->assertTrue((bool) $user->phone_verified);
        $this->assertSame('09170000002', end($this->texts)[0]);

        $this->get(route('verify.code'))->assertSee('new number ending in')->assertSee('0002')->assertSee('Skip for now');

        $this->post('/verify-code', ['otp' => $user->phone_verification_code])->assertRedirect(route('customer.shop'));

        $user->refresh();
        $this->assertSame('09170000002', $user->contact_number);
        $this->assertTrue((bool) $user->phone_verified);
    }

    public function test_an_unverified_number_is_replaced_and_texted_a_code(): void
    {
        $user = $this->customer(['contact_number' => '09170000001', 'phone_verified' => false, 'email_verified_at' => now()]);
        Sanctum::actingAs($user);

        $this->put(route('customer.profile.update'), $this->profile(['contact_number' => '09170000003']))
            ->assertRedirect(route('verify.code'));

        $user->refresh();
        $this->assertSame('09170000003', $user->contact_number);
        $this->assertFalse((bool) $user->phone_verified);
        $this->assertSame('09170000003', end($this->texts)[0]);
    }

    public function test_saving_the_profile_without_a_new_number_sends_nothing(): void
    {
        $user = $this->customer(['contact_number' => '09170000001', 'phone_verified' => true]);
        Sanctum::actingAs($user);

        $this->put(route('customer.profile.update'), $this->profile(['contact_number' => '09170000001']))
            ->assertSessionHas('success', 'Profile updated successfully.');

        $this->assertSame([], $this->texts);
    }

    public function test_the_profile_says_whether_the_number_is_verified(): void
    {
        Sanctum::actingAs($this->customer(['contact_number' => '09170000001', 'phone_verified' => false, 'email_verified_at' => now()]));
        $this->get(route('customer.shop'))->assertSee('Not verified')->assertSee('Verify now');

        Sanctum::actingAs($this->customer(['email' => 'v@example.test', 'contact_number' => '09170000009', 'phone_verified' => true]));
        $this->get(route('customer.shop'))->assertSee('bi-patch-check-fill me-1"></i>Verified', false);
    }

    public function test_verify_now_texts_the_number_on_the_account(): void
    {
        $user = $this->customer(['contact_number' => '09170000001', 'phone_verified' => false, 'email_verified_at' => now()]);
        Sanctum::actingAs($user);

        // A new number someone typed and walked away from.
        $this->withSession(['pending_contact_number' => '09179999999'])
            ->post(route('verify.code.resend'), ['verification_mode' => 'sms', 'target' => 'current'])
            ->assertRedirect(route('verify.code'));

        $this->assertSame('09170000001', end($this->texts)[0]);
    }

    // ---------------------------------------------------------------- helpers

    private function customer(array $overrides = []): User
    {
        return User::create($overrides + [
            'fullname' => 'Owner', 'email' => 'taken@example.test', 'password' => null,
            'role' => 'customer', 'contact_number' => '09123456789',
        ]);
    }

    private function profile(array $overrides = []): array
    {
        return $overrides + ['fullname' => 'Owner'];
    }
}
