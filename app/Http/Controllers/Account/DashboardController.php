<?php

namespace App\Http\Controllers\Account;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the customer account overview.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $orders = $user->orders()
            ->withCount('items')
            ->latest('placed_at')
            ->limit(5)
            ->get();

        return Inertia::render('Account/Dashboard', [
            'stats' => [
                'orders' => $user->orders()->count(),
                'spent' => (float) $user->orders()
                    ->where('payment_status', PaymentStatus::Paid)
                    ->sum('grand_total'),
                'addresses' => $user->addresses()->count(),
                'wishlist' => $user->wishlist()->first()?->items()->count() ?? 0,
            ],
            'recentOrders' => OrderResource::collection($orders)->resolve(),
        ]);
    }
}
