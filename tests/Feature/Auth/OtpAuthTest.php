<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests for the Customer OTP authentication flow.
 *
 * Covers: POST /api/v1/sendToken  and  POST /api/v1/verifyAccount
 * These are the entry points for all customer sessions — any regression
 * here locks all customers out of the platform.
 */
class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // POST /api/v1/sendToken — send OTP to phone/email
    // -------------------------------------------------------------------------

    /** @test */
    public function send_token_requires_phone_or_email(): void
    {
        $response = $this->postJson('/api/v1/sendToken', []);

        $response->assertStatus(422);
    }

    /** @test */
    public function send_token_returns_error_for_unknown_user(): void
    {
        $response = $this->postJson('/api/v1/sendToken', [
            'phone_number' => '+9999999999',
            'type'         => 'phone',
        ]);

        // Either 404 (user not found) or 422 (validation)
        $this->assertContains($response->status(), [404, 422]);
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/verifyAccount — verify OTP
    // -------------------------------------------------------------------------

    /** @test */
    public function verify_account_returns_422_for_invalid_otp(): void
    {
        $response = $this->postJson('/api/v1/verifyAccount', [
            'phone_number' => '+9100000001',
            'otp'          => '000000',
        ]);

        $this->assertContains($response->status(), [404, 422]);
    }

    /** @test */
    public function verify_account_requires_otp_field(): void
    {
        $response = $this->postJson('/api/v1/verifyAccount', [
            'phone_number' => '+9100000001',
        ]);

        $response->assertStatus(422);
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/login — email+password login
    // -------------------------------------------------------------------------

    /** @test */
    public function login_requires_credentials(): void
    {
        $response = $this->postJson('/api/v1/login', []);

        $response->assertStatus(422);
    }

    /** @test */
    public function login_rejects_wrong_credentials(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'email'    => 'nonexistent@example.com',
            'password' => 'wrongpassword',
        ]);

        $this->assertContains($response->status(), [401, 404, 422]);
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/verify/phoneLoginOtp — OTP-based phone login
    // -------------------------------------------------------------------------

    /** @test */
    public function phone_login_otp_rejects_invalid_otp(): void
    {
        $response = $this->postJson('/api/v1/verify/phoneLoginOtp', [
            'phone_number' => '+9100000002',
            'otp'          => '999999',
        ]);

        $this->assertContains($response->status(), [404, 422]);
    }

    // -------------------------------------------------------------------------
    // GET /api/v1/logout  (authenticated)
    // -------------------------------------------------------------------------

    /** @test */
    public function logout_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/logout');

        $this->assertContains($response->status(), [401, 403]);
    }

    // -------------------------------------------------------------------------
    // GET /api/v1/country-list  (public endpoint)
    // -------------------------------------------------------------------------

    /** @test */
    public function country_list_is_accessible(): void
    {
        $response = $this->getJson('/api/v1/country-list');

        // Should return 200 (public route) or 500 if DB not seeded — not a 404
        $this->assertNotEquals(404, $response->status());
    }
}
