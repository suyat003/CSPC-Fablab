<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AcceptsPrivacyPolicy;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use AcceptsPrivacyPolicy;
    // The landing page lists the shop's products, so it reads the database.
    use RefreshDatabase;

    /**
     * A basic test example. The landing page opens once the Privacy Policy
     * is accepted (AcceptPrivacyPolicyFirstTest).
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->acceptPrivacyPolicy()->get('/');

        $response->assertStatus(200);
    }
}
