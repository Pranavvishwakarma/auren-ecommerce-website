<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Http\Resources\Admin\AdminBannerResource;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BannerController extends Controller
{
    /**
     * Placements that the storefront actually renders.
     *
     * @var array<int, array{value: string, label: string}>
     */
    private const PLACEMENTS = [
        ['value' => 'home_hero', 'label' => 'Home Hero'],
        ['value' => 'home_promo', 'label' => 'Home Promo'],
    ];

    public function index(): Response
    {
        $banners = Banner::query()->orderBy('placement')->orderBy('position')->get();

        return Inertia::render('Admin/Banners/Index', [
            'banners' => AdminBannerResource::collection($banners),
            'placements' => self::PLACEMENTS,
        ]);
    }

    public function store(StoreBannerRequest $request): RedirectResponse
    {
        Banner::query()->create($request->validated());

        return back()->with('success', 'Banner created.');
    }

    public function update(UpdateBannerRequest $request, Banner $banner): RedirectResponse
    {
        $banner->update($request->validated());

        return back()->with('success', 'Banner updated.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();

        return back()->with('success', 'Banner deleted.');
    }
}
