<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Kategori::query()
                ->withCount(['produks' => fn ($query) => $query->withTrashed()])
                ->orderBy('nama_kategori')
                ->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['slug'] ?: $data['nama_kategori']);

        Kategori::create($data);

        return to_route('admin.categories.index')->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Kategori $category): RedirectResponse
    {
        $data = $this->validated($request, $category);
        $data['slug'] = Str::slug($data['slug'] ?: $data['nama_kategori']);
        $category->update($data);

        return to_route('admin.categories.index')->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Kategori $category): RedirectResponse
    {
        if ($category->produks()->withTrashed()->exists()) {
            return back()->withErrors(['category' => 'Pindahkan atau hapus produk terkait sebelum menghapus kategori ini.']);
        }

        $category->delete();

        return to_route('admin.categories.index')->with('status', 'Kategori berhasil dihapus.');
    }

    private function validated(Request $request, ?Kategori $category = null): array
    {
        return $request->validate([
            'nama_kategori' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('kategories', 'slug')->ignore($category?->id)],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);
    }
}
