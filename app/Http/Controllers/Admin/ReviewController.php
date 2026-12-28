<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\AdminReviewResource;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $reviews = Review::query()
            ->with(['product:id,name,slug', 'user:id,name'])
            ->when($status === 'pending', fn (Builder $query): Builder => $query->where('is_approved', false))
            ->when($status === 'approved', fn (Builder $query): Builder => $query->where('is_approved', true))
            ->when($request->integer('rating'), fn (Builder $query, int $rating): Builder => $query->where('rating', $rating))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Reviews/Index', [
            'reviews' => AdminReviewResource::collection($reviews),
            'stats' => [
                'total' => Review::query()->count(),
                'pending' => Review::query()->where('is_approved', false)->count(),
                'approved' => Review::query()->where('is_approved', true)->count(),
                'average' => round((float) Review::query()->avg('rating'), 1),
            ],
            'filters' => [
                'status' => $status,
                'rating' => $request->integer('rating'),
            ],
        ]);
    }

    public function approve(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => true]);
        $this->recalculateRating($review->product_id);

        return back()->with('success', 'Review approved.');
    }

    public function reject(Review $review): RedirectResponse
    {
        $review->update(['is_approved' => false]);
        $this->recalculateRating($review->product_id);

        return back()->with('success', 'Review hidden from the storefront.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $productId = $review->product_id;
        $review->delete();
        $this->recalculateRating($productId);

        return back()->with('success', 'Review deleted.');
    }

    /**
     * Refresh a product's cached rating average and count from its approved reviews.
     */
    private function recalculateRating(?int $productId): void
    {
        if ($productId === null) {
            return;
        }

        $product = Product::query()->find($productId);

        if ($product === null) {
            return;
        }

        $approved = $product->reviews()->where('is_approved', true);

        $product->update([
            'rating_avg' => round((float) $approved->avg('rating'), 2),
            'rating_count' => $approved->count(),
        ]);
    }
}
