<?php

namespace App\Services\Stripe;

use App\Models\Order;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripePaymentService
{
    private ?StripeClient $client = null;

    private function client(): StripeClient
    {
        if ($this->client === null) {
            $secret = config('services.stripe.secret');

            if (! is_string($secret) || $secret === '') {
                throw new \RuntimeException('Stripe secret key is not configured. Set STRIPE_SECRET in your environment.');
            }

            $this->client = new StripeClient($secret);
        }

        return $this->client;
    }

    /**
     * Create an embedded Stripe Checkout Session for the given order.
     */
    public function createSession(Order $order): Session
    {
        $lineItems = $order->items->map(fn ($item): array => [
            'price_data' => [
                'currency' => strtolower($order->currency ?? 'usd'),
                'unit_amount' => (int) round((float) $item->unit_price * 100),
                'product_data' => [
                    'name' => $item->product_name,
                ],
            ],
            'quantity' => $item->quantity,
        ])->all();

        return $this->client()->checkout->sessions->create([
            'ui_mode' => 'embedded',
            'mode' => 'payment',
            'line_items' => $lineItems,
            'metadata' => [
                'order_id' => $order->id,
                'order_number' => $order->number,
            ],
            'return_url' => route('checkout.stripe.return').'?session_id={CHECKOUT_SESSION_ID}',
        ]);
    }

    /**
     * Retrieve a Checkout Session with expanded payment_intent.
     */
    public function retrieveSession(string $sessionId): Session
    {
        return $this->client()->checkout->sessions->retrieve(
            $sessionId,
            ['expand' => ['payment_intent']],
        );
    }

    /**
     * Construct and verify a Stripe webhook event from the raw request.
     *
     * @throws SignatureVerificationException
     */
    public function constructWebhookEvent(string $payload, string $signature): Event
    {
        return Webhook::constructEvent(
            $payload,
            $signature,
            config('services.stripe.webhook_secret'),
        );
    }
}
