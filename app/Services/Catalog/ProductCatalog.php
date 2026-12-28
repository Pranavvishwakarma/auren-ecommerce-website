<?php

namespace App\Services\Catalog;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductCatalog
{
    public const PER_PAGE = 12;

    /**
     * Build the paginated catalog listing for the given filters.
     *
     * @param  array{q?: ?string, category?: ?string, min_price?: ?float, max_price?: ?float, sort?: string, sale?: bool, in_stock?: bool}  $filters
     */
    public function paginate(array $filters, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        return $this->query($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array{q?: ?string, category?: ?string, min_price?: ?float, max_price?: ?float, sort?: string, sale?: bool, in_stock?: bool}  $filters
     * @return Builder<Product>
     */
    public function query(array $filters): Builder
    {
        $query = Product::query()
            ->active()
            ->with(['category', 'primaryImage']);

        if (($filters['q'] ?? null) !== null && $filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';

            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('name', 'like', $term)
                    ->orWhere('short_description', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        if (($filters['category'] ?? null) !== null) {
            $query->whereHas('category', fn (Builder $inner) => $inner->where('slug', $filters['category']));
        }

        if (($filters['min_price'] ?? null) !== null) {
            $query->where('price', '>=', $filters['min_price']);
        }

        if (($filters['max_price'] ?? null) !== null) {
            $query->where('price', '<=', $filters['max_price']);
        }

        if (! empty($filters['sale'])) {
            $query->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'price');
        }

        if (! empty($filters['in_stock'])) {
            $query->where('stock', '>', 0);
        }

        $this->applySort($query, $filters['sort'] ?? 'featured');

        return $query;
    }

    /**
     * The lowest and highest active product prices, used to bound the price filter.
     *
     * @return array{min: float, max: float}
     */
    public function priceBounds(): array
    {
        $bounds = Product::query()
            ->active()
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
            ->first();

        return [
            'min' => (float) ($bounds->min_price ?? 0),
            'max' => (float) ($bounds->max_price ?? 0),
        ];
    }

    /**
     * Products from the same category, best sellers first.
     *
     * @return Collection<int, Product>
     */
    public function related(Product $product, int $limit = 4): Collection
    {
        return Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->getKey())
            ->with(['category', 'primaryImage'])
            ->orderByDesc('is_best_seller')
            ->orderByDesc('rating_avg')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'newest' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count')->orderByDesc('id'),
            default => $query->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id'),
        };
    }
}
