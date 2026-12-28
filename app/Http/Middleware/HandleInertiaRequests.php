<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Services\Cart\CartService;
use App\Services\Wishlist\WishlistService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'is_admin' => $user->isAdmin(),
                ],
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
            'nav' => [
                'categories' => fn () => Cache::remember(
                    'nav.categories',
                    now()->addHour(),
                    fn (): array => Category::query()
                        ->active()
                        ->orderBy('position')
                        ->get(['name', 'slug'])
                        ->map(fn (Category $category): array => [
                            'name' => $category->name,
                            'slug' => $category->slug,
                        ])
                        ->all(),
                ),
            ],
            'cart' => fn () => app(CartService::class)->summary(),
            'wishlist' => fn (): array => [
                'product_ids' => app(WishlistService::class)->productIds(),
            ],
        ];
    }
}
