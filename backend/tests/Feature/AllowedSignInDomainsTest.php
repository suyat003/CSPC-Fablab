<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AllowedEmailDomains;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\Concerns\FakesGoogleSignIn;
use Tests\TestCase;

/**
 * Customers sign in with a CSPC school Google account (@my.cspc.edu.ph) or
 * a Gmail account (@gmail.com): GOOGLE_ALLOWED_DOMAINS. Any other Google
 * account is turned away before a customer account is made or opened. Staff
 * and admins can use any address, since an admin gave them the role.
 */
class AllowedSignInDomainsTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    use FakesGoogleSignIn;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['fablab.allowed_email_domains' => 'my.cspc.edu.ph,gmail.com']);
    }

    /** @param  array<string, mixed>  $extra */
    private function account(string $role, string $email, array $extra = []): User
    {
        return User::create(array_merge([
            'fullname' => 'Lab Person', 'email' => $email, 'password' => null, 'role' => $role,
            'contact_number' => '09171234567', 'phone_verified' => true, 'email_verified_at' => now(),
        ], $extra));
    }

    public function test_a_school_or_gmail_account_makes_a_customer_account(): void
    {
        $this->returnFromGoogle('juan.delacruz@my.cspc.edu.ph', 'Juan Dela Cruz')
            ->assertRedirect(route('profile.complete'));
        $this->assertAuthenticatedAs(User::where('email', 'juan.delacruz@my.cspc.edu.ph')->sole(), 'web');

        auth('web')->logout();

        $this->returnFromGoogle('maria.santos@gmail.com', 'Maria Santos')
            ->assertRedirect(route('profile.complete'));
        $this->assertAuthenticatedAs(User::where('email', 'maria.santos@gmail.com')->sole(), 'web');
    }

    public function test_any_other_google_account_is_turned_away_and_no_account_is_made(): void
    {
        $this->returnFromGoogle('juan@yahoo.com')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', "Only @my.cspc.edu.ph or @gmail.com Google accounts can sign in here, and juan@yahoo.com isn't one. Try again and choose another account.");

        $this->assertGuest('web');
        $this->assertSame(0, User::count());

        // The card says so, where it stays.
        $this->get('/login')->assertSee("juan@yahoo.com isn't one.");
    }

    public function test_a_customer_account_from_before_the_rule_is_turned_away_too(): void
    {
        $this->account('customer', 'old.customer@outlook.com');

        $this->returnFromGoogle('old.customer@outlook.com')->assertRedirect(route('login'))->assertSessionHas('error');
        $this->assertGuest('web');
    }

    public function test_staff_and_admins_sign_in_from_any_address(): void
    {
        $staff = $this->account('staff', 'lab.tech@outlook.com');
        $this->returnFromGoogle('lab.tech@outlook.com')->assertRedirect(route('staff.dashboard'));
        $this->assertAuthenticatedAs($staff, 'web');

        auth('web')->logout();

        $admin = $this->account('admin', 'fablab.head@yahoo.com');
        $this->returnFromGoogle('fablab.head@yahoo.com')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_the_domain_has_to_match_exactly(): void
    {
        $lookalikes = [
            'juan@cspc.edu.ph', 'juan@x.my.cspc.edu.ph', 'juan@my.cspc.edu.ph.example.com',
            'juan@notmy.cspc.edu.ph', 'juan@gmail.com.example.com', 'juan@mail.gmail.com',
        ];

        foreach ($lookalikes as $email) {
            $this->returnFromGoogle($email)->assertRedirect(route('login'));
            $this->assertGuest('web');
        }
        $this->assertSame(0, User::count());

        // Capitals don't matter.
        $this->returnFromGoogle('Juan@MY.CSPC.EDU.PH')->assertRedirect(route('profile.complete'));
    }

    public function test_the_list_can_change_or_be_blank(): void
    {
        config(['fablab.allowed_email_domains' => ' my.cspc.edu.ph, @CSPC.edu.ph ,']);
        $this->assertSame(['my.cspc.edu.ph', 'cspc.edu.ph'], AllowedEmailDomains::all());
        $this->assertSame('@my.cspc.edu.ph or @cspc.edu.ph', AllowedEmailDomains::describe());
        $this->returnFromGoogle('teacher@cspc.edu.ph')->assertRedirect(route('profile.complete'));

        auth('web')->logout();

        config(['fablab.allowed_email_domains' => 'my.cspc.edu.ph,gmail.com,cspc.edu.ph']);
        $this->assertSame('@my.cspc.edu.ph, @gmail.com or @cspc.edu.ph', AllowedEmailDomains::describe());

        // Blank: any Google account.
        config(['fablab.allowed_email_domains' => '']);
        $this->assertFalse(AllowedEmailDomains::restricted());
        $this->returnFromGoogle('anyone@yahoo.com')->assertRedirect(route('profile.complete'));
    }

    public function test_the_sign_in_card_says_which_accounts_to_use(): void
    {
        $this->get('/login')->assertOk()->assertSee(
            'Sign in with your <strong class="auth-domain">@my.cspc.edu.ph</strong> or <strong class="auth-domain">@gmail.com</strong> Google account to continue.',
            false
        );

        config(['fablab.allowed_email_domains' => '']);
        $this->get('/login')->assertOk()
            ->assertSee('Sign in with your Google account to continue.')
            ->assertDontSee('auth-domain">', false);
    }

    /**
     * Google's account chooser always opens, so someone already signed in to
     * Google with another account can pick the right one.
     */
    public function test_google_always_offers_the_account_chooser(): void
    {
        config([
            'services.google.client_id' => 'test-client',
            'services.google.client_secret' => 'test-secret',
            // On the address the request goes to: begun anywhere else, the
            // sign-in is first moved there (GoogleSignInAddressTest).
            'services.google.redirect' => url('/auth/google/callback'),
        ]);

        $location = $this->acceptPrivacyPolicy()->get(route('auth.google'))->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString('prompt=select_account', $location);
    }
}
