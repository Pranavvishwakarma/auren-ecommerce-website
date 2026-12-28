<?php

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Stripe\StripePaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Tests\TestCase;

class StripePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_stripe_session(): void
    {
        $this->post('/checkout/stripe/session', $this->payload())
            ->assertRedirect('/login');
    }

    public function test_stripe_session_is_created_for_authenticated_user(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100.00, 'stock' => 10]);
        $this->cartFor($user, $product, 2);

        $this->mockStripe('cs_test_abc123', 'sec_abc123');

        $response = $this->actingAs($user)
            ->postJson('/checkout/stripe/session', $this->payload());

        $response->assertOk()
            ->assertJsonStructure(['client_secret', 'order_number']);

        $this->assertDatabaseHas('orders', ['user_id' => $user->id]);
        $this->assertDatabaseHas('payments', [
            'stripe_session_id' => 'cs_test_abc123',
            'method' => 'card',
            'status' => 'pending',
        ]);
    }

    public function test_server_calculates_amount_not_client(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 250.00, 'stock' => 10]);
        $this->cartFor($user, $product, 2);

        $this->mockStripe('cs_test_amounts', 'sec_amounts');

        $this->actingAs($user)->postJson('/checkout/stripe/session', $this->payload([
            'grand_total' => 1,
            'subtotal' => 1,
        ]));

        $order = Order::query()->firstOrFail();
        $this->assertSame(540.0, (float) $order->grand_total);
    }

    public function test_stock_is_reserved_on_session_creation(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 50.00, 'stock' => 5]);
        $this->cartFor($user, $product, 3);

        $this->mockStripe('cs_test_stock', 'sec_stock');

        $this->actingAs($user)->postJson('/checkout/stripe/session', $this->payload());

        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_session_creation_fails_with_empty_cart(): void
    {
        $user = User::factory()->create();

        // No mock needed — validation fails before the Stripe service is called.
        // But we still need to prevent the StripePaymentService constructor from
        // failing when STRIPE_SECRET is null in the test environment.
        $this->mock(StripePaymentService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createSession');
        });

        $this->actingAs($user)
            ->postJson('/checkout/stripe/session', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_session_creation_fails_with_insufficient_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 100.00, 'stock' => 1]);
        $this->cartFor($user, $product, 5);

        $this->mock(StripePaymentService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createSession');
        });

        $this->actingAs($user)
            ->postJson('/checkout/stripe/session', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_webhook_marks_order_paid_on_session_completed(): void
    {
        $payment = $this->makePayment();

        $this->postWebhook('checkout.session.completed', [
            'id' => $payment->stripe_session_id,
            'payment_status' => 'paid',
            'payment_intent' => 'pi_test_123',
        ], 'evt_001');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $payment->order_id,
            'payment_status' => 'paid',
            'status' => 'processing',
        ]);
    }

    public function test_webhook_handles_async_payment_pending(): void
    {
        $payment = $this->makePayment();

        $this->postWebhook('checkout.session.completed', [
            'id' => $payment->stripe_session_id,
            'payment_status' => 'unpaid',
            'payment_intent' => null,
        ], 'evt_002');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'processing',
        ]);
    }

    public function test_webhook_marks_failed_on_async_payment_failed(): void
    {
        $payment = $this->makePayment();

        $this->postWebhook('checkout.session.async_payment_failed', [
            'id' => $payment->stripe_session_id,
            'payment_status' => 'unpaid',
            'payment_intent' => null,
        ], 'evt_003');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
        ]);
    }

    public function test_webhook_cancels_order_on_session_expired(): void
    {
        $product = Product::factory()->create(['price' => 100.00, 'stock' => 5]);
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 100.00,
            'quantity' => 2,
            'line_total' => 200.00,
        ]);

        $payment = Payment::factory()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::Card,
            'status' => PaymentStatus::Pending,
            'amount' => 200.00,
            'stripe_session_id' => 'cs_expire_test',
        ]);

        $this->postWebhook('checkout.session.expired', [
            'id' => 'cs_expire_test',
            'payment_status' => 'unpaid',
            'payment_intent' => null,
        ], 'evt_004');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
        ]);

        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_duplicate_webhook_events_are_idempotent(): void
    {
        $payment = $this->makePayment();

        $fakeEvent = Event::constructFrom([
            'id' => 'evt_dupe_001',
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'object' => 'checkout.session',
                    'id' => $payment->stripe_session_id,
                    'payment_status' => 'paid',
                    'payment_intent' => 'pi_test_dupe',
                ],
            ],
        ]);

        // Set up mock to allow the same event twice
        $this->mock(StripePaymentService::class, function (MockInterface $mock) use ($fakeEvent): void {
            $mock->shouldReceive('constructWebhookEvent')->twice()->andReturn($fakeEvent);
        });

        // First delivery
        $this->post('/webhooks/stripe', [], ['Stripe-Signature' => 'valid_sig'])
            ->assertSuccessful();

        // Second delivery of the same event
        $this->post('/webhooks/stripe', [], ['Stripe-Signature' => 'valid_sig'])
            ->assertSuccessful();

        // State must remain at 'paid' — only the first event did work
        $this->assertSame(
            1,
            Payment::query()->where('id', $payment->id)->where('status', 'paid')->count(),
        );
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $this->mock(StripePaymentService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('constructWebhookEvent')
                ->once()
                ->andThrow(new SignatureVerificationException('Invalid signature'));
        });

        $this->post('/webhooks/stripe', [], ['Stripe-Signature' => 'bad_signature'])
            ->assertStatus(400);
    }

    public function test_session_status_requires_authentication(): void
    {
        $this->get('/checkout/stripe/session/cs_test_abc')
            ->assertRedirect('/login');
    }

    public function test_session_status_is_scoped_to_authenticated_user(): void
    {
        $ownerUser = User::factory()->create();
        $otherUser = User::factory()->create();

        $order = Order::factory()->create(['user_id' => $ownerUser->id]);
        Payment::factory()->create([
            'order_id' => $order->id,
            'stripe_session_id' => 'cs_owner_session',
        ]);

        $this->actingAs($otherUser)
            ->get('/checkout/stripe/session/cs_owner_session')
            ->assertForbidden();
    }

    public function test_cod_checkout_still_works(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'AUREN Nova X1', 'price' => 100.00, 'stock' => 5]);
        $this->cartFor($user, $product, 1);

        $this->actingAs($user)
            ->post('/checkout', $this->payload(['payment_method' => 'cod']))
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'method' => 'cod',
            'status' => 'pending',
        ]);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function cartFor(User $user, Product $product, int $quantity = 1): Cart
    {
        $cart = Cart::factory()->create(['user_id' => $user->id]);

        CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $product->price,
        ]);

        return $cart;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Ada Lovelace',
            'customer_email' => 'ada@auren.test',
            'customer_phone' => '+1-555-0100',
            'full_name' => 'Ada Lovelace',
            'phone' => '+1-555-0100',
            'line1' => '1 Infinite Loop',
            'line2' => null,
            'city' => 'Cupertino',
            'state' => 'CA',
            'postal_code' => '95014',
            'country' => 'US',
            'delivery_method' => 'standard',
            'payment_method' => 'card',
            'notes' => null,
        ], $overrides);
    }

    /**
     * Mock StripePaymentService::createSession() to return a fake session.
     */
    private function mockStripe(string $sessionId, string $clientSecret): void
    {
        $this->mock(StripePaymentService::class, function (MockInterface $mock) use ($sessionId, $clientSecret): void {
            $fakeSession = StripeSession::constructFrom([
                'id' => $sessionId,
                'client_secret' => $clientSecret,
                'status' => 'open',
                'payment_status' => 'unpaid',
            ]);

            $mock->shouldReceive('createSession')->once()->andReturn($fakeSession);
        });
    }

    /**
     * Create a pending payment row with a known stripe_session_id.
     */
    private function makePayment(string $sessionId = 'cs_test_webhook_session'): Payment
    {
        $user = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
        ]);

        return Payment::factory()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::Card,
            'status' => PaymentStatus::Pending,
            'amount' => 200.00,
            'stripe_session_id' => $sessionId,
        ]);
    }

    /**
     * Post a fake Stripe webhook event, bypassing signature verification.
     *
     * @param  array<string, mixed>  $sessionData
     */
    private function postWebhook(string $eventType, array $sessionData, string $eventId = 'evt_test'): void
    {
        // Bypass signature verification by mocking constructWebhookEvent
        $fakeEvent = Event::constructFrom([
            'id' => $eventId,
            'type' => $eventType,
            'data' => [
                'object' => array_merge([
                    'object' => 'checkout.session',
                    'payment_status' => 'unpaid',
                    'payment_intent' => null,
                ], $sessionData),
            ],
        ]);

        $this->mock(StripePaymentService::class, function (MockInterface $mock) use ($fakeEvent): void {
            $mock->shouldReceive('constructWebhookEvent')->once()->andReturn($fakeEvent);
        });

        $this->post('/webhooks/stripe', [], ['Stripe-Signature' => 'valid_sig'])
            ->assertSuccessful();
    }
}
