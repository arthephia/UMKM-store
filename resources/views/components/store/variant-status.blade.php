{{-- Status stok & SKU varian terpilih. --}}
<div class="mt-6 space-y-1 text-xs" aria-live="polite">
    <p x-show="status === 'in'" class="text-accent">● In stock <span x-text="current ? '· ' + current.stok + ' tersedia' : ''"></span></p>
    <p x-show="status === 'low'" x-cloak class="text-amber-700">● Low stock · tersisa <span x-text="current ? current.stok : ''"></span></p>
    <p x-show="status === 'out'" x-cloak class="text-red-700">● <span x-text="current ? 'Out of stock' : 'Varian ini tidak tersedia'"></span></p>
    <p x-show="current" x-cloak class="text-ink/70">SKU: <span x-text="current ? current.sku : ''"></span></p>
</div>
