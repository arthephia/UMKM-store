@php($editing = $product->exists)
<x-layouts.admin :title="$editing ? 'Ubah produk' : 'Produk baru'">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-xs uppercase tracking-[0.16em] text-accent">Katalog</p><h1 class="mt-2 font-display text-4xl">{{ $editing ? 'Ubah produk' : 'Produk baru' }}</h1></div>
        <a href="{{ route('admin.products.index') }}" class="text-sm underline underline-offset-4">Kembali ke produk</a>
    </div>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" class="mt-7 space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <section class="grid gap-5 border border-ink/10 bg-bg p-5 sm:grid-cols-2 sm:p-7">
            <label class="text-sm">Nama produk
                <input name="nama_produk" value="{{ old('nama_produk', $product->nama_produk) }}" required class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            </label>
            <label class="text-sm">Slug (kosongkan untuk dibuat otomatis)
                <input name="slug" value="{{ old('slug', $product->slug) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            </label>
            <label class="text-sm">Kategori
                <select name="kategori_id" required class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('kategori_id', $product->kategori_id) == $category->id)>{{ $category->nama_kategori }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm">Harga (Rp)
                <input type="number" name="harga" min="0" step="1" value="{{ old('harga', $product->harga) }}" required class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            </label>
            <label class="text-sm">Berat (gram)
                <input type="number" name="berat" min="0" value="{{ old('berat', $product->berat ?? 0) }}" required class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            </label>
            <label class="text-sm">Status
                <select name="status" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                    <option value="aktif" @selected(old('status', $product->status ?? 'aktif') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(old('status', $product->status) === 'nonaktif')>Nonaktif</option>
                </select>
            </label>
            <label class="text-sm sm:col-span-2">Path atau URL gambar utama
                <input name="gambar_utama" value="{{ old('gambar_utama', $product->gambar_utama) }}" placeholder="images/product.jpg atau https://..." class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            </label>
            <label class="text-sm sm:col-span-2">Atau unggah gambar utama
                <input type="file" name="gambar_file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm">
            </label>
            <label class="text-sm sm:col-span-2">Unggah gambar galeri tambahan
                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm">
            </label>
            <label class="text-sm sm:col-span-2">Deskripsi
                <textarea name="deskripsi" rows="4" class="mt-2 block w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">{{ old('deskripsi', $product->deskripsi) }}</textarea>
            </label>
            <label class="text-sm">URL video
                <input name="video_url" value="{{ old('video_url', $product->video_url) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            </label>
            <label class="flex items-center gap-2 self-end pb-3 text-sm">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="border-ink/25 text-accent focus:ring-accent"> Tampilkan di beranda
            </label>
            @foreach (['bahan' => 'Bahan', 'perawatan' => 'Petunjuk perawatan', 'size_guide' => 'Panduan ukuran'] as $field => $label)
                <label class="text-sm sm:col-span-2">{{ $label }}
                    <textarea name="{{ $field }}" rows="3" class="mt-2 block w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">{{ old($field, $product->$field) }}</textarea>
                </label>
            @endforeach
            @if ($product->exists && $product->images->isNotEmpty())
                <div class="sm:col-span-2"><p class="text-sm">Galeri saat ini</p><div class="mt-2 flex flex-wrap gap-3">@foreach ($product->images as $image)<img src="{{ $image->url }}" alt="" class="h-16 w-16 object-cover">@endforeach</div></div>
            @endif
        </section>

        <section class="border border-ink/10 bg-bg p-5 sm:p-7" x-data="{ variants: @js($variants) }">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div><p class="text-xs uppercase tracking-wider text-ink/55">Opsi produk</p><h2 class="mt-1 font-display text-2xl">Varian dan stok</h2></div>
                <button type="button" @click="variants.push({id: null, ukuran: '', warna: '', sku: '', stok: 0, alert_at: 5})" class="border border-ink/20 px-3 py-2 text-sm hover:bg-surface">＋ Tambah varian</button>
            </div>
            <div class="mt-5 space-y-4">
                <template x-for="(variant, index) in variants" :key="index">
                    <div class="grid gap-3 border border-ink/10 bg-[#f5f4f0] p-4 sm:grid-cols-2 xl:grid-cols-5">
                        <input type="hidden" x-bind:name="'varians[' + index + '][id]'" x-model="variant.id">
                        <label class="text-xs">Ukuran<input x-bind:name="'varians[' + index + '][ukuran]'" x-model="variant.ukuran" class="mt-1 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                        <label class="text-xs">Warna<input x-bind:name="'varians[' + index + '][warna]'" x-model="variant.warna" class="mt-1 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                        <label class="text-xs">SKU<input x-bind:name="'varians[' + index + '][sku]'" x-model="variant.sku" required class="mt-1 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                        <label class="text-xs">Stok<input type="number" min="0" x-bind:name="'varians[' + index + '][stok]'" x-model="variant.stok" required class="mt-1 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                        <label class="text-xs">Batas peringatan stok<input type="number" min="0" x-bind:name="'varians[' + index + '][alert_at]'" x-model="variant.alert_at" required class="mt-1 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                    </div>
                </template>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button class="bg-accent px-6 py-3 text-sm text-white hover:bg-accent/90">{{ $editing ? 'Simpan perubahan' : 'Buat produk' }}</button>
            <a href="{{ route('admin.products.index') }}" class="border border-ink/20 bg-bg px-6 py-3 text-sm hover:bg-surface">Batal</a>
        </div>
    </form>
</x-layouts.admin>
