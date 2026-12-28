<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\Admin\AdminProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * List products with search, category and status filtering.
     */
    public function index(Request $request): Response
    {
        $products = Product::query()
            ->with(['category', 'primaryImage'])
            ->when($request->string('search')->toString(), function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($request->string('category')->toString(), fn (Builder $query, string $slug): Builder => $query->whereHas('category', fn (Builder $query): Builder => $query->where('slug', $slug)))
            ->when($request->string('status')->toString() === 'active', fn (Builder $query): Builder => $query->where('is_active', true))
            ->when($request->string('status')->toString() === 'inactive', fn (Builder $query): Builder => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Products/Index', [
            'products' => AdminProductResource::collection($products),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'slug'])->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])->all(),
            'filters' => [
                'search' => $request->string('search')->toString(),
                'category' => $request->string('category')->toString(),
                'status' => $request->string('status')->toString(),
            ],
        ]);
    }

    /**
     * Show the form for creating a product.
     */
    public function create(): Response
    {
        return Inertia::render('Admin/Products/Form', [
            'product' => null,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::query()->create($this->attributes($request->validated(), null));

        return redirect()
            ->route('admin.products.edit', $product->slug)
            ->with('success', "Product \"{$product->name}\" created.");
    }

    /**
     * Show the form for editing a product.
     */
    public function edit(Product $product): Response
    {
        $product->load(['category', 'images', 'variants']);

        return Inertia::render('Admin/Products/Form', [
            'product' => AdminProductResource::make($product),
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($this->attributes($request->validated(), $product));

        return redirect()
            ->route('admin.products.edit', $product->slug)
            ->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', "Product \"{$product->name}\" deleted.");
    }

    /**
     * Normalise the validated payload into persistable product attributes,
     * deriving a unique slug when one is not supplied.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, ?Product $product): array
    {
        if (filled($validated['slug'] ?? null)) {
            $validated['slug'] = Str::slug((string) $validated['slug']);
        } elseif ($product === null) {
            $validated['slug'] = $this->uniqueSlug((string) $validated['name']);
        } else {
            unset($validated['slug']);
        }

        return $validated;
    }

    /**
     * Build a slug from the product name, appending a suffix if it is taken.
     */
    private function uniqueSlug(string $name, ?Product $product = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Product::query()
            ->where('slug', $slug)
            ->when($product !== null, fn (Builder $query): Builder => $query->whereKeyNot($product->id))
            ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function categoryOptions(): array
    {
        return Category::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => ['id' => $category->id, 'name' => $category->name])
            ->all();
    }
}
