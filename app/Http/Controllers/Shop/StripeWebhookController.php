<?php

namespace App\Http\Controllers\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Checkout\CheckoutService;
use App\Services\Stripe\StripePaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    public function __construct(
        private readonly StripePaymentService $stripe,
        private readonly CheckoutService $checkout,
    ) {}

    /**
     * Handle an incoming Stripe webhook event.
     */
    public function handle(Request $request): Response
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature', '');

        try {
            $event = $this->stripe->constructWebhookEvent($payload, $signature);
        } catch (SignatureVerificationException) {
            return response('Invalid signature', 400);
        }

        $session = $event->data->object;

        match ($event->type) {
            'checkout.session.completed' => $this->handleSessionCompleted($session, $event->id),
            'checkout.session.async_payment_succeeded' => $this->handleAsyncSucceeded($session, $event->id),
            'checkout.session.async_payment_failed' => $this->handleAsyncFailed($session, $event->id),
            'checkout.session.expired' => $this->handleSessionExpired($session, $event->id),
            default => null,
        };

        return response('', 200);
    }

    private function handleSessionCompleted(StripeSession $session, string $eventId): void
    {
        DB::transaction(function () use ($session, $eventId): void {
            $payment = Payment::query()
                ->lockForUpdate()
                ->with('order')
                ->where('stripe_session_id', $session->id)
                ->first();

            if ($payment === null) {
                return;
            }

            $processed = $payment->stripe_event_ids ?? [];

            if (in_array($eventId, $processed, true)) {
                return;
            }

            if ($session->payment_status === 'paid') {
                $payment->update([
                    'status' => PaymentStatus::Paid,
                    'paid_at' => now(),
                    'transaction_reference' => is_string($session->payment_intent)
                        ? $session->payment_intent
                        : $session->payment_intent?->id,
                    'stripe_event_ids' => array_merge($processed, [$eventId]),
                ]);

                $payment->order->update([
                    'payment_status' => PaymentStatus::Paid,
                    'status' => OrderStatus::Processing,
                ]);
            } else {
                // async payment method — not yet confirmed
                $payment->update([
                    'status' => PaymentStatus::Processing,
                    'stripe_event_ids' => array_merge($processed, [$eventId]),
                ]);
            }
        });
    }

    private function handleAsyncSucceeded(StripeSession $session, string $eventId): void
    {
        DB::transaction(function () use ($session, $eventId): void {
            $payment = Payment::query()
                ->lockForUpdate()
                ->with('order')
                ->where('stripe_session_id', $session->id)
                ->first();

            if ($payment === null) {
                return;
            }

            $processed = $payment->stripe_event_ids ?? [];

            if (in_array($eventId, $processed, true)) {
                return;
            }

            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'transaction_reference' => is_string($session->payment_intent)
                    ? $session->payment_intent
                    : $session->payment_intent?->id,
                'stripe_event_ids' => array_merge($processed, [$eventId]),
            ]);

            $payment->order->update([
                'payment_status' => PaymentStatus::Paid,
                'status' => OrderStatus::Processing,
            ]);
        });
    }

    private function handleAsyncFailed(StripeSession $session, string $eventId): void
    {
        DB::transaction(function () use ($session, $eventId): void {
            $payment = Payment::query()
                ->lockForUpdate()
                ->with('order')
                ->where('stripe_session_id', $session->id)
                ->first();

            if ($payment === null) {
                return;
            }

            $processed = $payment->stripe_event_ids ?? [];

            if (in_array($eventId, $processed, true)) {
                return;
            }

            $payment->update([
                'status' => PaymentStatus::Failed,
                'stripe_event_ids' => array_merge($processed, [$eventId]),
            ]);

            $payment->order->update([
                'payment_status' => PaymentStatus::Failed,
            ]);

            $this->checkout->restock($payment->order);
        });
    }

    private function handleSessionExpired(StripeSession $session, string $eventId): void
    {
        DB::transaction(function () use ($session, $eventId): void {
            $payment = Payment::query()
                ->lockForUpdate()
                ->with('order')
                ->where('stripe_session_id', $session->id)
                ->first();

            if ($payment === null) {
                return;
            }

            $processed = $payment->stripe_event_ids ?? [];

            if (in_array($eventId, $processed, true)) {
                return;
            }

            $payment->update([
                'status' => PaymentStatus::Failed,
                'stripe_event_ids' => array_merge($processed, [$eventId]),
            ]);

            $payment->order->update([
                'payment_status' => PaymentStatus::Failed,
                'status' => OrderStatus::Cancelled,
            ]);

            $this->checkout->restock($payment->order);
        });
    }
}
