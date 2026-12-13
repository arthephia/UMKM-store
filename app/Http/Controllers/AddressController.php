<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Models\UserAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AddressController extends Controller
{
    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->except(['is_default', 'editing_address']);

        DB::transaction(function () use ($request, $user, $data) {
            // Alamat pertama otomatis menjadi default; selain itu sesuai pilihan pengguna.
            $makeDefault = $request->boolean('is_default') || ! $user->addresses()->exists();

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create($data + ['is_default' => $makeDefault]);
        });

        return $this->back('Alamat ditambahkan.');
    }

    public function update(AddressRequest $request, UserAddress $address): RedirectResponse
    {
        Gate::authorize('manage', $address);

        DB::transaction(function () use ($request, $address) {
            $address->update($request->safe()->except(['is_default', 'editing_address']));

            // Default hanya dapat dipindahkan dengan menandai alamat lain (selalu ada satu default).
            if ($request->boolean('is_default') && ! $address->is_default) {
                $this->makeDefault($address);
            }
        });

        return $this->back('Alamat diperbarui.');
    }

    public function default(Request $request, UserAddress $address): RedirectResponse
    {
        Gate::authorize('manage', $address);

        DB::transaction(fn () => $this->makeDefault($address));

        return $this->back('Alamat utama diperbarui.');
    }

    public function destroy(Request $request, UserAddress $address): RedirectResponse
    {
        Gate::authorize('manage', $address);

        DB::transaction(function () use ($request, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $next = $request->user()->addresses()->latest('id')->first();
                $next?->update(['is_default' => true]);
            }
        });

        return $this->back('Alamat dihapus.');
    }

    private function makeDefault(UserAddress $address): void
    {
        UserAddress::query()->where('user_id', $address->user_id)->update(['is_default' => false]);
        $address->update(['is_default' => true]);
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('profile.edit')->with('address_status', $message);
    }
}
