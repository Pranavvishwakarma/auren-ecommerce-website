<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\Checkout\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    /**
     * List the authenticated customer's orders.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Order::class);

        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->latest('placed_at')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Account/Orders/Index', [
            'orders' => OrderResource::collection($orders),
        ]);
    }

    /**
     * Display a single order belonging to the customer.
     */
    public function show(Order $order): Response
    {
        $this->authorize('view', $order);

        $order->load(['items.product.primaryImage', 'payments'])->loadCount('items');

        return Inertia::render('Account/Orders/Show', [
            'order' => OrderResource::make($order),
        ]);
    }

    /**
     * Cancel an order that has not yet shipped, returning stock to inventory.
     */
    public function cancel(Order $order): RedirectResponse
    {
        $this->authorize('cancel', $order);

        $this->checkout->restock($order);

        $order->update(['status' => OrderStatus::Cancelled]);

        return back()->with('success', 'Your order has been cancelled.');
    }
}
