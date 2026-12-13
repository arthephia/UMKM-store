<?php

namespace App\Services;

use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\User;
use App\Models\VarianProduk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keranjang: guest memakai session_id, pengguna login memakai user_id.
 * Keunikan baris dijaga oleh unique(owner_key, varian_produk_id) sehingga varian yang sama tidak terduplikasi.
 */
class CartService
{
    public const MAX_QTY = 99;

    private ?Collection $items = null;

    public function ownerKey(): string
    {
        $user = auth()->user();

        return $user
            ? Cart::keyForUser($user->id)
            : Cart::keyForSession(session()->getId());
    }

    /** @return Collection<int, Cart> */
    public function items(): Collection
    {
        return Cart::query()
            ->where('owner_key', $this->ownerKey())
            ->with(['varian.produk.kategori'])
            ->orderBy('id')
            ->get()
            ->filter(fn (Cart $c) => $c->varian && $c->varian->produk)
            ->values();
    }

    public function count(): int
    {
        return (int) $this->items()->sum('qty');
    }

    public function subtotal(): float
    {
        return (float) $this->items()->sum(fn (Cart $c) => $c->qty * (float) $c->varian->produk->harga);
    }

    /** Tambah ke keranjang; qty digabung bila varian sudah ada. Stok divalidasi ulang dari database. */
    public function add(int $varianId, int $qty = 1): Cart
    {
        if ($qty < 1) {
            throw new CartException('Jumlah minimal 1.');
        }

        $row = DB::transaction(function () use ($varianId, $qty) {
            $varian = $this->lockVarian($varianId);
            if (! $varian || ! $this->purchasable($varian)) {
                throw new CartException('Produk ini tidak tersedia.');
            }

            $key = $this->ownerKey();
            $row = Cart::query()
                ->where('owner_key', $key)
                ->where('varian_produk_id', $varian->id)
                ->lockForUpdate()
                ->first();

            $newQty = ($row?->qty ?? 0) + $qty;
            $this->assertStock($varian, $newQty);

            if ($row) {
                $row->update(['qty' => $newQty]);

                return $row;
            }

            $user = auth()->user();

            return Cart::create([
                'user_id' => $user?->id,
                'session_id' => $user ? null : session()->getId(),
                'owner_key' => $key,
                'varian_produk_id' => $varian->id,
                'qty' => $qty,
            ]);
        });

        $this->items = null;

        return $row;
    }

    /** Ubah jumlah. qty 0 = hapus. Melebihi stok terbaru ditolak (jumlah lama dipertahankan). */
    public function update(Cart $cart, int $qty): ?Cart
    {
        $this->ensureOwned($cart);

        if ($qty <= 0) {
            $this->remove($cart);

            return null;
        }

        DB::transaction(function () use ($cart, $qty) {
            $varian = $this->lockVarian($cart->varian_produk_id);
            if (! $varian || ! $this->purchasable($varian)) {
                throw new CartException('Produk ini tidak lagi tersedia. Hapus dari tas Anda.');
            }
            $this->assertStock($varian, $qty);
            $cart->update(['qty' => $qty]);
        });

        $this->items = null;

        return $cart->refresh();
    }

    public function remove(Cart $cart): void
    {
        $this->ensureOwned($cart);
        $cart->delete();
        $this->items = null;
    }

    /**
     * Pindahkan keranjang guest (session_id) ke pengguna: gabungkan varian yang sama,
     * batasi sesuai stok terbaru, buang item yang sudah tidak tersedia, lalu hapus keranjang guest.
     */
    public function mergeGuestCart(string $sessionId, User $user): void
    {
        $guestKey = Cart::keyForSession($sessionId);
        $userKey = Cart::keyForUser($user->id);

        DB::transaction(function () use ($guestKey, $userKey, $user) {
            $guestRows = Cart::query()->where('owner_key', $guestKey)->lockForUpdate()->get();

            foreach ($guestRows as $row) {
                $varian = $this->lockVarian($row->varian_produk_id);

                if ($varian && $this->purchasable($varian) && $varian->stok > 0) {
                    $existing = Cart::query()
                        ->where('owner_key', $userKey)
                        ->where('varian_produk_id', $row->varian_produk_id)
                        ->first();

                    $qty = min(($existing?->qty ?? 0) + $row->qty, $varian->stok, self::MAX_QTY);

                    if ($existing) {
                        $existing->update(['qty' => $qty]);
                    } else {
                        Cart::create([
                            'user_id' => $user->id,
                            'session_id' => null,
                            'owner_key' => $userKey,
                            'varian_produk_id' => $row->varian_produk_id,
                            'qty' => $qty,
                        ]);
                    }
                }

                $row->delete(); // keranjang guest selalu dibersihkan
            }

            // Validasi ulang seluruh keranjang pengguna terhadap stok terbaru.
            Cart::query()->where('owner_key', $userKey)->get()->each(function (Cart $cart) {
                $varian = $this->lockVarian($cart->varian_produk_id);

                if (! $varian || ! $this->purchasable($varian) || $varian->stok <= 0) {
                    $cart->delete();
                } elseif ($cart->qty > $varian->stok) {
                    $cart->update(['qty' => $varian->stok]);
                }
            });
        });

        $this->items = null;
    }

    private function lockVarian(int $id): ?VarianProduk
    {
        return VarianProduk::query()->with('produk.kategori')->lockForUpdate()->find($id);
    }

    private function purchasable(VarianProduk $varian): bool
    {
        $produk = $varian->produk;

        return $produk
            && ! $produk->trashed()
            && $produk->status === 'aktif'
            && $produk->kategori?->status === 'aktif';
    }

    private function assertStock(VarianProduk $varian, int $qty): void
    {
        if ($varian->stok <= 0) {
            throw new CartException('Stok varian ini habis.');
        }
        if ($qty > self::MAX_QTY) {
            throw new CartException('Maksimal '.self::MAX_QTY.' pcs per item.');
        }
        if ($qty > $varian->stok) {
            throw new CartException("Stok tidak mencukupi. Tersisa {$varian->stok} pcs.");
        }
    }

    private function ensureOwned(Cart $cart): void
    {
        abort_unless($cart->owner_key === $this->ownerKey(), 404);
    }
}
