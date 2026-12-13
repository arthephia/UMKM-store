@php
    $wa = $store->whatsappUrl('Halo '.$store->store_name.', saya ingin bertanya tentang produk Anda.');
    $adminUrl = \Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : route('login');
    $social = collect($store->social_media ?? [])
        ->filter(fn ($url) => is_string($url) && preg_match('~^https?://~i', $url));
    $col = 'text-sm font-medium hover:underline underline-offset-4';
@endphp
<footer class="mt-24 bg-ink text-white">
    <div class="mx-auto max-w-[1440px] px-6 py-10 lg:px-16 lg:py-12">
        <div class="grid gap-10 lg:grid-cols-[1fr_auto_auto_auto] lg:gap-16">
            <div>
                <a href="{{ route('home') }}" class="text-[26px] font-medium uppercase tracking-wide">{{ $store->store_name }}</a>
                @if (filled($store->tagline))
                    <p class="mt-4 max-w-md text-[15px] leading-relaxed text-white/80">{{ $store->tagline }}</p>
                @endif
            </div>

            <nav aria-label="Footer" class="flex flex-col gap-3">
                <a href="{{ route('shop.index') }}" class="{{ $col }}">Shop</a>
                <a href="{{ route('story') }}" class="{{ $col }}">Our Story</a>
                <a href="{{ route('gallery') }}" class="{{ $col }}">Gallery</a>
                <a href="{{ route('faq') }}" class="{{ $col }}">Reviews</a>
            </nav>

            <div class="flex flex-col gap-3 text-sm">
                @if ($wa)
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-medium hover:underline underline-offset-4">
                        Contact on WhatsApp <x-store.icon name="arrow-up-right" />
                    </a>
                @endif
                @if (filled($store->contact_email))
                    <a href="mailto:{{ $store->contact_email }}" class="text-white/80 hover:text-white">{{ $store->contact_email }}</a>
                @endif
                @if (filled($store->address))
                    <p class="max-w-xs text-white/80">{{ $store->address }}</p>
                @endif
                @if (filled($store->operational_info))
                    <p class="max-w-xs whitespace-pre-line text-xs text-white/60">{{ $store->operational_info }}</p>
                @endif
                @if ($social->isNotEmpty())
                    <ul class="flex gap-4 pt-1">
                        @foreach ($social as $name => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="capitalize text-white/80 hover:text-white">{{ $name }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div class="mt-12 flex flex-wrap items-center justify-between gap-4 text-xs text-white/70">
            <p>© {{ date('Y') }} {{ $store->store_name }}. All rights reserved.</p>
            <a href="{{ $adminUrl }}" class="hover:text-white">Admin</a>
        </div>
    </div>
</footer>
