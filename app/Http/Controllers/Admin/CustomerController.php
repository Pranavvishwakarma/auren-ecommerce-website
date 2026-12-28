<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Http\Resources\Admin\AdminOrderResource;
use App\Http\Resources\Admin\CustomerResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $customers = User::query()
            ->where('role', UserRole::Customer)
            ->when($request->string('search')->toString(), function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->withCount('orders')
            ->withSum('orders', 'grand_total')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Customers/Index', [
            'customers' => CustomerResource::collection($customers),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function show(User $customer): Response
    {
        abort_unless($customer->role === UserRole::Customer, 404);

        $customer->loadCount('orders')->loadSum('orders', 'grand_total');

        return Inertia::render('Admin/Customers/Show', [
            'customer' => CustomerResource::make($customer),
            'orders' => AdminOrderResource::collection(
                $customer->orders()->withCount('items')->latest('placed_at')->limit(10)->get(),
            ),
            'addresses' => AddressResource::collection($customer->addresses()->get()),
        ]);
    }
}
