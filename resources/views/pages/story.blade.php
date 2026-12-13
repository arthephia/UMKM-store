@php
    $paragraphs = $store->storyParagraphs();
    $intro = $paragraphs[0] ?? $store->tagline;
    $rest = array_slice($paragraphs, 1);
    $wa = $store->whatsappUrl('Halo '.$store->store_name.', saya ingin bertanya.');
@endphp
<x-layouts.store title="Our Story" :description="$intro">
    <div class="mx-auto max-w-[1440px] px-6 pb-4 pt-7 lg:px-16">
        <x-store.breadcrumb :items="['Home' => route('home'), 'Our Story' => null]" />

        <div class="mt-10 grid gap-8 lg:grid-cols-[1fr_500px] lg:gap-24">
            <div>
                <p class="text-xs uppercase tracking-wider text-accent">Our Story</p>
                <h1 class="mt-5 font-display text-5xl leading-[1.15] text-ink lg:text-[72px]">{{ filled($store->tagline) ? $store->tagline : $store->store_name }}</h1>
            </div>
            <p class="self-end text-[15px] leading-relaxed text-ink/70">{{ $intro }}</p>
        </div>

        <img src="{{ $store->aboutSrc() }}" alt="{{ $store->store_name }}" class="mt-12 aspect-[1312/540] w-full object-cover">

        @if ($rest)
            <section class="mt-16 grid gap-8 lg:grid-cols-[650px_1fr] lg:gap-24">
                <h2 class="font-display text-4xl leading-tight text-ink lg:text-[44px]">Built on the everyday.</h2>
                <div class="space-y-5 text-[15px] leading-relaxed text-ink/70">
                    @foreach ($rest as $p)
                        <p>{{ $p }}</p>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-16 grid gap-6 md:grid-cols-3 lg:gap-9" aria-label="Brand values">
            @foreach ($store->pillars() as $i => $pillar)
                <div class="bg-surface p-6">
                    <p class="text-sm font-medium text-ink">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }} / {{ $pillar['title'] }}</p>
                    @if (filled($pillar['text'] ?? null))
                        <p class="mt-5 text-sm leading-relaxed text-ink/70">{{ $pillar['text'] }}</p>
                    @endif
                </div>
            @endforeach
        </section>

        <div class="mt-12 flex flex-wrap gap-3">
            <x-store.button :href="route('shop.index')">Shop all <x-store.icon name="arrow-right" /></x-store.button>
            @if ($wa)
                <x-store.button variant="secondary" :href="$wa" target="_blank" rel="noopener">Ask on WhatsApp <x-store.icon name="arrow-up-right" /></x-store.button>
            @endif
        </div>
    </div>
</x-layouts.store>
