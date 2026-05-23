<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AddressLabel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    public function index(Request $request): Response
    {
        $addresses = Address::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('is_primary')
            ->orderByDesc('created_at')
            ->get(['uuid', 'label', 'address', 'city', 'state', 'country', 'postal_code', 'latitude', 'longitude', 'is_primary']);

        return Inertia::render('settings/Addresses', [
            'addresses'     => $addresses,
            'labelOptions'  => AddressLabel::options(),
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $userId    = $request->user()->id;

        // If this is the user's first address, make it primary automatically
        $hasExisting = Address::query()->where('user_id', $userId)->exists();

        Address::create(array_merge($validated, [
            'user_id'    => $userId,
            'is_primary' => ! $hasExisting,
        ]));

        return back()->with('success', 'Address added.');
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($address, $request);

        $address->update($request->validated());

        return back()->with('success', 'Address updated.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($address, $request);

        $wasPrimary = $address->is_primary;
        $address->delete();

        // Promote the next most-recent address to primary if needed
        if ($wasPrimary) {
            Address::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->first()
                ?->update(['is_primary' => true]);
        }

        return back()->with('success', 'Address removed.');
    }

    public function setLocation(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($address, $request);

        $validated = $request->validate([
            'latitude'  => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $address->update($validated);

        return back()->with('success', 'Location saved.');
    }

    public function setPrimary(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($address, $request);

        // Clear existing primary
        Address::query()
            ->where('user_id', $request->user()->id)
            ->where('is_primary', true)
            ->update(['is_primary' => false]);

        $address->update(['is_primary' => true]);

        return back()->with('success', 'Primary address updated.');
    }

    private function authorizeAddress(Address $address, Request $request): void
    {
        abort_unless($address->user_id === $request->user()->id, 403);
    }
}
