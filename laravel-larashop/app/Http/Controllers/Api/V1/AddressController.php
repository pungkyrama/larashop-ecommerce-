<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ShippingZone;
use App\Http\Controllers\Controller;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest()->get();

        return AddressResource::collection($addresses);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $this->validated($request);

        $data['is_default'] = ($data['is_default'] ?? false) || $user->addresses()->doesntExist();

        if ($data['is_default']) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address = $user->addresses()->create($data);

        return (new AddressResource($address))->response()->setStatusCode(201);
    }

    public function show(Address $address)
    {
        Gate::authorize('view', $address);

        return new AddressResource($address);
    }

    public function update(Request $request, Address $address)
    {
        Gate::authorize('update', $address);

        $data = $this->validated($request);

        if ($data['is_default'] ?? false) {
            $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
        }

        $address->update($data);

        return new AddressResource($address);
    }

    public function destroy(Address $address)
    {
        Gate::authorize('delete', $address);

        $address->delete();

        return response()->json(['message' => 'Alamat berhasil dihapus.']);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'province' => ['required', Rule::in(ShippingZone::provinces())],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'full_address' => ['required', 'string', 'max:500'],
            'is_default' => ['boolean'],
        ], ['province.in' => 'Pilih provinsi dari daftar.']);
    }
}
