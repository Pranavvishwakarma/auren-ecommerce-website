<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminOrderResource;
use App\Http\Resources\Admin\AdminProductResource;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Orders in any of these states count towards recognised revenue.
     *
     * @var array<int, OrderStatus>
     */
    private const REVENUE_STATUSES = [
        OrderStatus::Pending,
        OrderStatus::Processing,
        OrderStatus::Shipped,
        OrderStatus::Delivered,
    ];

    public function __invoke(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->stats(),
            'revenueChart' => $this->revenueChart(),
            'statusBreakdown' => $this->statusBreakdown(),
            'topProducts' => $this->topProducts(),
            'recentOrders' => AdminOrderResource::collection($this->recentOrders()),
            'lowStockProducts' => AdminProductResource::collection($this->lowStockProducts()),
        ]);
    }

    /**
     * @return array<string, float|int>
     */
    private function stats(): array
    {
        return [
            'revenue' => round((float) Order::query()->whereIn('status', self::REVENUE_STATUSES)->sum('grand_total'), 2),
            'orders' => Order::query()->count(),
            'customers' => User::query()->where('role', UserRole::Customer)->count(),
            'products' => Product::query()->count(),
            'pending_reviews' => Review::query()->where('is_approved', false)->count(),
            'subscribers' => NewsletterSubscriber::query()->where('is_subscribed', true)->count(),
            'low_stock' => Product::query()->whereColumn('stock', '<=', 'low_stock_threshold')->count(),
        ];
    }

    /**
     * Twelve months of recognised revenue, oldest first.
     *
     * @return array<int, array{label: string, total: float}>
     */
    private function revenueChart(): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths(11);

        $totals = Order::query()
            ->whereIn('status', self::REVENUE_STATUSES)
            ->whereNotNull('placed_at')
            ->where('placed_at', '>=', $start)
            ->get(['placed_at', 'grand_total'])
            ->groupBy(fn (Order $order): string => $order->placed_at->format('Y-m'))
            ->map(fn ($orders): float => round((float) $orders->sum('grand_total'), 2));

        $series = [];

        for ($offset = 11; $offset >= 0; $offset--) {
            $month = Carbon::now()->startOfMonth()->subMonths($offset);
            $key = $month->format('Y-m');

            $series[] = [
                'label' => $month->format('M Y'),
                'total' => $totals->get($key, 0.0),
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array{status: string, label: string, count: int}>
     */
    private function statusBreakdown(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(OrderStatus::cases())
            ->map(fn (OrderStatus $status): array => [
                'status' => $status->value,
                'label' => $status->label(),
                'count' => (int) $counts->get($status->value, 0),
            ])
            ->all();
    }

    /**
     * @return array<int, array{name: string, sold: int, revenue: float}>
     */
    private function topProducts(): array
    {
        return OrderItem::query()
            ->selectRaw('product_name, sum(quantity) as sold, sum(line_total) as revenue')
            ->groupBy('product_name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) $row->product_name,
                'sold' => (int) $row->sold,
                'revenue' => round((float) $row->revenue, 2),
            ])
            ->all();
    }

    /**
     * @return Collection<int, Order>
     */
    private function recentOrders(): Collection
    {
        return Order::query()
            ->withCount('items')
            ->latest('placed_at')
            ->limit(5)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    private function lowStockProducts(): Collection
    {
        return Product::query()
            ->with('primaryImage')
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->orderBy('stock')
            ->limit(5)
            ->get();
    }
}
