<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\ProductIndexRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductDetailResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ReviewResource;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\ProductCatalog;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private readonly ProductCatalog $catalog) {}

    /**
     * Display the product listing with filters, sorting and pagination.
     */
    public function index(ProductIndexRequest $request): Response
    {
        return $this->listing($request, $request->filters());
    }

    /**
     * Display the product listing scoped to a single category.
     */
    public function byCategory(ProductIndexRequest $request, Category $category): Response
    {
        $filters = $request->filters();
        $filters['category'] = $category->slug;

        return $this->listing($request, $filters, $category);
    }

    /**
     * Display a single product.
     */
    public function show(Product $product): Response
    {
        abort_unless($product->is_active, 404);

        $product->load(['category', 'images', 'variants', 'approvedReviews.user']);

        return Inertia::render('Shop/Show', [
            'product' => ProductDetailResource::make($product),
            'reviews' => ReviewResource::collection($product->approvedReviews),
            'reviewSummary' => $this->reviewSummary($product),
            'relatedProducts' => ProductResource::collection($this->catalog->related($product)),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function listing(ProductIndexRequest $request, array $filters, ?Category $category = null): Response
    {
        return Inertia::render('Shop/Index', [
            'products' => ProductResource::collection($this->catalog->paginate($filters)),
            'categories' => CategoryResource::collection($this->categories()),
            'priceBounds' => $this->catalog->priceBounds(),
            'filters' => [
                ...$filters,
                'category_name' => $category?->name,
                'category_description' => $category?->description,
            ],
        ]);
    }

    /**
     * Aggregate the approved reviews into a rating summary.
     *
     * @return array{average: float, count: int, distribution: array<int, int>}
     */
    private function reviewSummary(Product $product): array
    {
        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        foreach ($product->approvedReviews as $review) {
            $rating = (int) $review->rating;

            if (isset($distribution[$rating])) {
                $distribution[$rating]++;
            }
        }

        return [
            'average' => round((float) $product->rating_avg, 1),
            'count' => (int) $product->rating_count,
            'distribution' => $distribution,
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Category>
     */
    private function categories(): \Illuminate\Database\Eloquent\Collection
    {
        return Category::query()->active()->withCount('products')->orderBy('position')->get();
    }
}
