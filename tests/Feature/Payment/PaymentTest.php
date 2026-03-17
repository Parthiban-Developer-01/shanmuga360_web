<?php

namespace Tests\Feature\Payment;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests for the payment flows.
 *
 * Covers: payment options, Stripe payment intent, and payment confirmation.
 * Financial bugs = client liability. These paths must never be left untested.
 */
class PaymentTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // GET /api/v1/payment/options/{page}  (authenticated)
    // -------------------------------------------------------------------------

    /** @test */
    public function get_payment_options_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/payment/options/checkout');

        $this->assertContains($response->status(), [401, 403]);
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/create-payment-intent  (Stripe — authenticated)
    // -------------------------------------------------------------------------

    /** @test */
    public function create_payment_intent_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/create-payment-intent', [
            'amount'   => 1000,
            'currency' => 'usd',
        ]);

        $this->assertContains($response->status(), [401, 403]);
    }

    /** @test */
    public function create_payment_intent_rejects_missing_amount(): void
    {
        $user = $this->createCustomer();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/create-payment-intent', [
                // amount is missing
                'currency' => 'usd',
            ]);

        $this->assertNotEquals(200, $response->status());
    }

    /** @test */
    public function create_payment_intent_rejects_zero_amount(): void
    {
        $user = $this->createCustomer();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/create-payment-intent', [
                'amount'   => 0,
                'currency' => 'usd',
            ]);

        $this->assertNotEquals(200, $response->status());
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/confirm-payment-intent  (Stripe — authenticated)
    // -------------------------------------------------------------------------

    /** @test */
    public function confirm_payment_intent_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/confirm-payment-intent', [
            'payment_intent_id' => 'pi_fake',
        ]);

        $this->assertContains($response->status(), [401, 403]);
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/payment/{gateway}  (generic payment — authenticated)
    // -------------------------------------------------------------------------

    /** @test */
    public function post_payment_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/payment/stripe', []);

        $this->assertContains($response->status(), [401, 403]);
    }

    /** @test */
    public function post_payment_with_unknown_gateway_returns_error(): void
    {
        $user = $this->createCustomer();

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/payment/nonexistent_gateway_xyz', [
                'amount' => 500,
            ]);

        // Should return an error — not a 200
        $this->assertNotEquals(200, $response->status());
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function createCustomer(): \Illuminate\Database\Eloquent\Model
    {
        \DB::table('users')->insert([
            'name'         => 'Payment Test User',
            'email'        => 'payment_test@example.com',
            'phone_number' => '+91700000001',
            'auth_token'   => 'payment_user_token_123',
            'status'       => 1,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return \App\Models\User::where('email', 'payment_test@example.com')->first();
    }
}
