<x-layouts.admin title="Kategori">
    <div><p class="text-xs uppercase tracking-[0.16em] text-accent">Katalog</p><h1 class="mt-2 font-display text-4xl">Kategori</h1></div>
    <section class="mt-6 border border-ink/10 bg-bg p-5 sm:p-7">
        <h2 class="font-display text-2xl">Tambah kategori</h2>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_1fr_180px_auto]">
            @csrf
            <input name="nama_kategori" value="{{ old('nama_kategori') }}" placeholder="Nama kategori" required class="h-11 border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            <input name="slug" value="{{ old('slug') }}" placeholder="Slug (opsional)" class="h-11 border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
            <select name="status" class="h-11 border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select>
            <button class="bg-accent px-5 text-sm text-white hover:bg-accent/90">Tambah</button>
        </form>
    </section>

    <div class="mt-6 overflow-x-auto border border-ink/10 bg-bg">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="bg-surface/70 text-xs uppercase tracking-wider text-ink/55"><tr><th class="px-5 py-4">Nama / slug</th><th class="px-5 py-4">Produk</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Simpan</th><th class="px-5 py-4">Hapus</th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr class="border-t border-ink/10">
                        <td class="px-5 py-3">
                            <form id="category-{{ $category->id }}" method="POST" action="{{ route('admin.categories.update', $category) }}">@csrf @method('PUT')</form>
                            <input form="category-{{ $category->id }}" name="nama_kategori" value="{{ $category->nama_kategori }}" required class="h-9 w-full border-ink/15 bg-bg text-sm">
                            <input form="category-{{ $category->id }}" name="slug" value="{{ $category->slug }}" class="mt-1 h-8 w-full border-ink/15 bg-bg text-xs text-ink/60">
                        </td>
                        <td class="px-5 py-3">{{ $category->produks_count }}</td>
                        <td class="px-5 py-3"><select form="category-{{ $category->id }}" name="status" class="h-9 border-ink/15 bg-bg text-sm"><option value="aktif" @selected($category->status === 'aktif')>Aktif</option><option value="nonaktif" @selected($category->status === 'nonaktif')>Nonaktif</option></select></td>
                        <td class="px-5 py-3"><button form="category-{{ $category->id }}" class="underline underline-offset-4">Simpan</button></td>
                        <td class="px-5 py-3">
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">@csrf @method('DELETE')<button class="text-red-700 underline underline-offset-4" @disabled($category->produks_count > 0)>Hapus</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-5 py-10 text-center text-ink/55" colspan="5">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-5">{{ $categories->links() }}</div>
</x-layouts.admin>
