{{-- Notifikasi keranjang (sukses/gagal) dan error validasi form keranjang. --}}
@php
    $success = session('cart_success');
    $error = session('cart_error') ?? $errors->first('varian_produk_id') ?: $errors->first('qty');
    $error = $error ?: null;
@endphp
@if ($success || $error)
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition.opacity
         class="fixed right-4 top-4 z-[60] w-[calc(100%-2rem)] max-w-sm border bg-bg p-4 text-sm shadow-sm {{ $error ? 'border-red-700/40' : 'border-accent/40' }}"
         role="{{ $error ? 'alert' : 'status' }}">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="{{ $error ? 'text-red-700' : 'text-ink' }}">{{ $error ?: $success }}</p>
                @if ($success && ! request()->routeIs('bag.index'))
                    <a href="{{ route('bag.index') }}" class="mt-1 inline-flex items-center gap-1 font-medium text-accent underline underline-offset-4">View bag <x-store.icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                @endif
            </div>
            <button type="button" @click="show = false" aria-label="Tutup"><x-store.icon name="x" class="h-4 w-4" /></button>
        </div>
    </div>
@endif
