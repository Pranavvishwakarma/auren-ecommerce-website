<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderRequest;
use App\Http\Resources\Admin\AdminOrderResource;
use App\Models\Order;
use App\Services\Checkout\CheckoutService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function index(Request $request): Response
    {
        $orders = Order::query()
            ->when($request->string('search')->toString(), function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%");
                });
            })
            ->when($request->string('status')->toString(), fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($request->string('payment_status')->toString(), fn (Builder $query, string $status): Builder => $query->where('payment_status', $status))
            ->withCount('items')
            ->latest('placed_at')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Orders/Index', [
            'orders' => AdminOrderResource::collection($orders),
            'statuses' => $this->statusOptions(),
            'paymentStatuses' => $this->paymentStatusOptions(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'payment_status' => $request->string('payment_status')->toString(),
            ],
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load(['items.product.primaryImage'])->loadCount('items');

        return Inertia::render('Admin/Orders/Show', [
            'order' => AdminOrderResource::make($order),
            'statuses' => $this->statusOptions(),
            'paymentStatuses' => $this->paymentStatusOptions(),
        ]);
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $validated = $request->validated();
        $previous = $order->status;

        $order->update($validated);

        // Returning stock once, the first time an order enters a refunded or
        // cancelled state, keeps inventory truthful.
        if (isset($validated['status'])) {
            $updated = OrderStatus::from($validated['status']);
            $restockStates = [OrderStatus::Cancelled, OrderStatus::Refunded];

            if (in_array($updated, $restockStates, true) && ! in_array($previous, $restockStates, true)) {
                $this->checkout->restock($order);
            }
        }

        return back()->with('success', "Order {$order->number} updated.");
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return collect(OrderStatus::cases())
            ->map(fn (OrderStatus $status): array => ['value' => $status->value, 'label' => $status->label()])
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function paymentStatusOptions(): array
    {
        return collect(PaymentStatus::cases())
            ->map(fn (PaymentStatus $status): array => ['value' => $status->value, 'label' => $status->label()])
            ->all();
    }
}
