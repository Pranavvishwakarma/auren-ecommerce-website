<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreAddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    /**
     * List the customer's saved addresses.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Account/Addresses', [
            'addresses' => AddressResource::collection(
                $request->user()
                    ->addresses()
                    ->orderByDesc('is_default_shipping')
                    ->orderBy('id')
                    ->get()
            )->resolve(),
        ]);
    }

    /**
     * Store a new address for the customer.
     */
    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $address = $request->user()->addresses()->create($request->validated());

        $this->syncDefaults($request, $address);

        return back()->with('success', 'Address saved.');
    }

    /**
     * Update one of the customer's addresses.
     */
    public function update(StoreAddressRequest $request, Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $address->update($request->validated());

        $this->syncDefaults($request, $address);

        return back()->with('success', 'Address updated.');
    }

    /**
     * Remove one of the customer's addresses.
     */
    public function destroy(Address $address): RedirectResponse
    {
        $this->authorize('delete', $address);

        $address->delete();

        return back()->with('success', 'Address removed.');
    }

    /**
     * Ensure only one address is flagged as the default for each purpose.
     */
    private function syncDefaults(StoreAddressRequest $request, Address $address): void
    {
        if ($request->boolean('is_default_shipping')) {
            $request->user()->addresses()
                ->whereKeyNot($address->id)
                ->update(['is_default_shipping' => false]);
        }

        if ($request->boolean('is_default_billing')) {
            $request->user()->addresses()
                ->whereKeyNot($address->id)
                ->update(['is_default_billing' => false]);
        }
    }
}
