<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Resources\BannerResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Display the storefront landing page.
     */
    public function __invoke(): Response
    {
        $relations = ['category', 'primaryImage'];

        return Inertia::render('Home', [
            'heroBanners' => BannerResource::collection(
                Banner::query()->active()->placement('home_hero')->orderBy('position')->get()
            ),
            'promoBanners' => BannerResource::collection(
                Banner::query()->active()->placement('home_promo')->orderBy('position')->get()
            ),
            'categories' => CategoryResource::collection(
                Category::query()->active()->withCount('products')->orderBy('position')->get()
            ),
            'featuredProducts' => ProductResource::collection(
                Product::query()->active()->featured()->with($relations)->orderByDesc('published_at')->limit(8)->get()
            ),
            'newArrivals' => ProductResource::collection(
                Product::query()->active()->where('is_new_arrival', true)->with($relations)->orderByDesc('published_at')->limit(8)->get()
            ),
            'bestSellers' => ProductResource::collection(
                Product::query()->active()->where('is_best_seller', true)->with($relations)->orderByDesc('rating_avg')->limit(8)->get()
            ),
        ]);
    }
}
