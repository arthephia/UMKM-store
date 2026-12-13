<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Produk::query()->with('kategori')->withSum('varians as total_stok', 'stok')->latest('id');
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($subquery) use ($term) {
                $subquery->where('nama_produk', 'like', '%'.$term.'%')
                    ->orWhere('slug', 'like', '%'.$term.'%')
                    ->orWhereHas('varians', fn ($variant) => $variant->where('sku', 'like', '%'.$term.'%'));
            });
        }

        return view('admin.products.index', [
            'products' => $query->paginate(15)->withQueryString(),
            'search' => (string) $request->query('q', ''),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Produk());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        $product = DB::transaction(function () use ($request, $data) {
            $product = Produk::create($this->productAttributes($request, $data));
            $this->saveVariants($product, $data['varians']);

            return $product;
        });

        $this->saveImages($request, $product);

        return to_route('admin.products.edit', $product)->with('status', 'Produk berhasil dibuat.');
    }

    public function edit(Produk $product): View
    {
        return $this->form($product->load(['images', 'varians']));
    }

    public function update(Request $request, Produk $product): RedirectResponse
    {
        $data = $this->validateProduct($request, $product);
        DB::transaction(function () use ($request, $product, $data) {
            $product->update($this->productAttributes($request, $data));
            $this->saveVariants($product, $data['varians']);
        });
        $this->saveImages($request, $product);

        return to_route('admin.products.edit', $product)->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Produk $product): RedirectResponse
    {
        $product->delete();

        return to_route('admin.products.index')->with('status', 'Produk berhasil diarsipkan.');
    }

    private function form(Produk $product): View
    {
        $variants = old('varians');
        if ($variants === null) {
            $variants = $product->exists
                ? $product->varians->map(fn (VarianProduk $variant) => [
                    'id' => $variant->id,
                    'ukuran' => $variant->ukuran,
                    'warna' => $variant->warna,
                    'sku' => $variant->sku,
                    'stok' => $variant->stok,
                    'alert_at' => $variant->alert_at,
                ])->values()->all()
                : [['id' => null, 'ukuran' => '', 'warna' => '', 'sku' => '', 'stok' => 0, 'alert_at' => 5]];
        }

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Kategori::query()->orderBy('nama_kategori')->get(),
            'variants' => $variants,
        ]);
    }

    private function validateProduct(Request $request, ?Produk $product = null): array
    {
        $variantRules = [];
        foreach ($request->input('varians', []) as $index => $variant) {
            $variantRules["varians.{$index}.id"] = ['nullable', 'integer'];
            $variantRules["varians.{$index}.ukuran"] = ['nullable', 'string', 'max:50'];
            $variantRules["varians.{$index}.warna"] = ['nullable', 'string', 'max:50'];
            $variantRules["varians.{$index}.sku"] = [
                'required', 'string', 'max:64', 'distinct',
                Rule::unique('varian_produks', 'sku')->ignore($variant['id'] ?? null),
            ];
            $variantRules["varians.{$index}.stok"] = ['required', 'integer', 'min:0', 'max:100000'];
            $variantRules["varians.{$index}.alert_at"] = ['required', 'integer', 'min:0', 'max:100000'];
        }

        $data = $request->validate(array_merge([
            'kategori_id' => ['required', 'integer', 'exists:kategories,id'],
            'nama_produk' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('produks', 'slug')->ignore($product?->id)],
            'harga' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'berat' => ['required', 'integer', 'min:0', 'max:1000000'],
            'gambar_utama' => ['nullable', 'string', 'max:255'],
            'gambar_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'bahan' => ['nullable', 'string', 'max:5000'],
            'perawatan' => ['nullable', 'string', 'max:5000'],
            'size_guide' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'is_featured' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'varians' => ['required', 'array', 'min:1', 'max:30'],
        ], $variantRules));

        foreach ($data['varians'] as $variant) {
            if (! empty($variant['id']) && (! $product || ! $product->varians()->whereKey($variant['id'])->exists())) {
                abort(422, 'Varian produk tidak valid.');
            }
        }
        $variantOptions = [];
        foreach ($data['varians'] as $variant) {
            $option = mb_strtolower(trim((string) ($variant['ukuran'] ?? '')).'|'.trim((string) ($variant['warna'] ?? '')));
            if (isset($variantOptions[$option])) {
                throw ValidationException::withMessages([
                    'varians' => 'Kombinasi ukuran dan warna varian harus unik.',
                ]);
            }
            $variantOptions[$option] = true;
        }

        return $data;
    }

    private function productAttributes(Request $request, array $data): array
    {
        unset($data['varians'], $data['images'], $data['gambar_file']);
        $data['slug'] = $this->uniqueSlug($data['slug'] ?: $data['nama_produk'], $request->route('product'));
        $data['is_featured'] = $request->boolean('is_featured');
        if ($request->hasFile('gambar_file')) {
            $data['gambar_utama'] = $request->file('gambar_file')->store('products', 'public');
        }

        return $data;
    }

    private function saveVariants(Produk $product, array $variants): void
    {
        foreach ($variants as $attributes) {
            $id = $attributes['id'] ?? null;
            unset($attributes['id']);
            if ($id) {
                $product->varians()->whereKey($id)->update($attributes);
            } else {
                $product->varians()->create($attributes);
            }
        }
    }

    private function saveImages(Request $request, Produk $product): void
    {
        foreach ($request->file('images', []) as $index => $image) {
            $product->images()->create([
                'image_path' => $image->store('products/gallery', 'public'),
                'sort_order' => $product->images()->count(),
            ]);
        }
    }

    private function uniqueSlug(string $value, ?Produk $routeProduct = null): string
    {
        $base = Str::slug($value) ?: 'product';
        $slug = $base;
        $suffix = 2;
        while (Produk::withTrashed()->where('slug', $slug)
            ->when($routeProduct, fn ($query) => $query->where('id', '!=', $routeProduct->id))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
