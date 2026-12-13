<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\VarianProduk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(): View
    {
        $moves = BarangMasuk::query()->with(['varian.produk', 'user'])->latest('tanggal')->limit(15)->get()
            ->map(fn (BarangMasuk $move) => ['move' => $move, 'type' => 'in'])
            ->merge(
                BarangKeluar::query()->with(['varian.produk', 'user'])->latest('tanggal')->limit(15)->get()
                    ->map(fn (BarangKeluar $move) => ['move' => $move, 'type' => 'out'])
            )
            ->sortByDesc(fn (array $row) => $row['move']->created_at)
            ->take(15)
            ->values();

        return view('admin.inventory.index', [
            'variants' => VarianProduk::query()->with('produk')->orderBy('produk_id')->orderBy('sku')->paginate(20),
            'selectVariants' => VarianProduk::query()->with('produk')->orderBy('sku')->get(),
            'moves' => $moves,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:varian_produks,id'],
            'direction' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $variant = VarianProduk::query()->lockForUpdate()->findOrFail($data['variant_id']);
            if ($data['direction'] === 'out' && $variant->stok < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak mencukupi. Hanya {$variant->stok} unit yang tersedia.",
                ]);
            }

            $variant->increment('stok', $data['direction'] === 'in' ? $data['quantity'] : -$data['quantity']);
            $model = $data['direction'] === 'in' ? BarangMasuk::class : BarangKeluar::class;
            $model::create([
                'varian_produk_id' => $variant->id,
                'user_id' => $request->user()->id,
                'jumlah' => $data['quantity'],
                'tanggal' => $data['tanggal'],
                'catatan' => $data['catatan'] ?? null,
                'sumber' => 'manual',
            ]);
        });

        return to_route('admin.inventory.index')->with('status', 'Perubahan stok berhasil dicatat.');
    }
}
