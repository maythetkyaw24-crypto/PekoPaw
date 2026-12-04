<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\Request;

/** Screen 28 – Add / edit delivery address. */
class AddressController extends Controller
{
    public function create()
    {
        return view('account.address-form', ['address' => new Address(['city' => 'Yangon'])]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request);
        $isDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

        if ($isDefault) {
            $user->addresses()->update(['is_default' => false]);
        }
        $user->addresses()->create(['is_default' => $isDefault] + $data);

        return redirect()->to(route('profile').'#addresses')->with('success', 'Address saved.');
    }

    public function edit(Request $request, Address $address)
    {
        $this->authorizeAddress($request, $address);

        return view('account.address-form', ['address' => $address]);
    }

    public function update(Request $request, Address $address)
    {
        $this->authorizeAddress($request, $address);
        $address->update($this->validated($request));

        if ($request->boolean('is_default')) {
            $this->makeDefault($request, $address);
        }

        return redirect()->to(route('profile').'#addresses')->with('success', 'Address updated.');
    }

    public function setDefault(Request $request, Address $address)
    {
        $this->authorizeAddress($request, $address);
        $this->makeDefault($request, $address);

        return back()->with('success', 'Default address changed.');
    }

    public function destroy(Request $request, Address $address)
    {
        $this->authorizeAddress($request, $address);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault && ($next = $request->user()->addresses()->first())) {
            $next->update(['is_default' => true]);
        }

        return back()->with('success', 'Address removed.');
    }

    private function makeDefault(Request $request, Address $address): void
    {
        $request->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);
    }

    private function validated(Request $request): array
    {
        $request->merge(['phone' => \App\Support\Rules::cleanPhone($request->input('phone'))]);

        return $request->validate([
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => \App\Support\Rules::phone(),
            'street_address' => ['required', 'string', 'max:500'],
            'township' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ], \App\Support\Rules::messages());
    }

    private function authorizeAddress(Request $request, Address $address): void
    {
        abort_unless((int) $address->user_id === (int) $request->user()->user_id, 403);
    }
}
