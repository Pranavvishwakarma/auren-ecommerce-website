<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Http\Requests\Admin\UpdateCouponRequest;
use App\Http\Resources\Admin\AdminCouponResource;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(Request $request): Response
    {
        $coupons = Coupon::query()
            ->when(
                $request->string('search')->toString(),
                fn (Builder $query, string $search): Builder => $query->where('code', 'like', '%'.Str::upper($search).'%'),
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Coupons/Index', [
            'coupons' => AdminCouponResource::collection($coupons),
            'types' => collect(CouponType::cases())
                ->map(fn (CouponType $type): array => ['value' => $type->value, 'label' => $type->label()])
                ->all(),
            'filters' => ['search' => $request->string('search')->toString()],
        ]);
    }

    public function store(StoreCouponRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['code'] = Str::upper($data['code']);

        Coupon::query()->create($data);

        return back()->with('success', "Coupon {$data['code']} created.");
    }

    public function update(UpdateCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $data = $request->validated();

        if (isset($data['code'])) {
            $data['code'] = Str::upper($data['code']);
        }

        $coupon->update($data);

        return back()->with('success', 'Coupon updated.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }
}
