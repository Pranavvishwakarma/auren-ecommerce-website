<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\ProductIndexRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Services\Catalog\ProductCatalog;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function __construct(private readonly ProductCatalog $catalog) {}

    /**
     * Display catalog results for a free-text search query.
     */
    public function __invoke(ProductIndexRequest $request): Response
    {
        $filters = $request->filters();
        $filters['sort'] = $filters['sort'] ?? 'featured';

        return Inertia::render('Shop/Search', [
            'products' => ProductResource::collection($this->catalog->paginate($filters)),
            'categories' => CategoryResource::collection(
                Category::query()->active()->withCount('products')->orderBy('position')->get()
            ),
            'priceBounds' => $this->catalog->priceBounds(),
            'filters' => $filters,
        ]);
    }
}
