<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\StripeSessionRequest;
use App\Models\Payment;
use App\Services\Checkout\CheckoutService;
use App\Services\Stripe\StripePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripePaymentController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly StripePaymentService $stripe,
    ) {}

    /**
     * Create a Stripe Checkout Session and a pending order.
     */
    public function createSession(StripeSessionRequest $request): JsonResponse
    {
        $order = $this->checkout->placeOrder(
            $request->user(),
            $request->customer(),
            $request->shippingSnapshot(),
            $request->deliveryMethod(),
            $request->paymentMethod(),
            $request->string('notes')->value() ?: null,
        );

        $session = $this->stripe->createSession($order);

        $order->payments()->first()?->update(['stripe_session_id' => $session->id]);

        return response()->json([
            'client_secret' => $session->client_secret,
            'order_number' => $order->number,
        ]);
    }

    /**
     * Return the Stripe session status for the return page.
     * This is for UI polling only — order fulfilment is handled by webhook.
     */
    public function sessionStatus(Request $request, string $sessionId): JsonResponse
    {
        $payment = Payment::query()
            ->with('order')
            ->where('stripe_session_id', $sessionId)
            ->first();

        if ($payment === null || $payment->order->user_id !== $request->user()->id) {
            abort(403);
        }

        $session = $this->stripe->retrieveSession($sessionId);

        return response()->json([
            'status' => $session->status,
            'payment_status' => $session->payment_status,
            'order_number' => $payment->order->number,
        ]);
    }
}
