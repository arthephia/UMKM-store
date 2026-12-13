{{--
    Form Add to Bag. Dinonaktifkan sampai varian dipilih dan stok > 0 (validasi final tetap di server).
    price     : teks harga statis (halaman produk)
    priceExpr : ekspresi JS untuk harga dinamis (Quick View), mis. "product.price"
--}}
@props(['price' => null, 'priceExpr' => null])
@php $priceJs = $priceExpr ?? \Illuminate\Support\Js::from((string) $price)->toHtml(); @endphp
<form method="POST" action="{{ route('bag.items.store') }}" class="mt-6">
    @csrf
    <input type="hidden" name="varian_produk_id" :value="current ? current.id : ''">
    <input type="hidden" name="qty" value="1">
    <x-store.button type="submit" class="w-full" x-bind:disabled="!canAdd">
        <span x-text="canAdd ? ('Add to bag · ' + {!! $priceJs !!}) : (current ? 'Out of stock' : 'Pilih varian')"></span>
    </x-store.button>
</form>
