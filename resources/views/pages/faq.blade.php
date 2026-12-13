@php $wa = $store->whatsappUrl('Halo '.$store->store_name.', saya punya pertanyaan.'); @endphp
<x-layouts.store title="FAQ" description="Pertanyaan yang sering diajukan tentang pemesanan, pembayaran, dan pengiriman.">
    <div class="mx-auto max-w-[1440px] px-6 pb-4 pt-7 lg:px-16">
        <x-store.breadcrumb :items="['Home' => route('home'), 'FAQ' => null]" />

        <div class="mt-8 grid gap-10 lg:mt-10 lg:grid-cols-[360px_1fr] lg:gap-24">
            <div>
                <h1 class="font-display text-4xl leading-tight text-ink lg:text-[44px]">Frequently asked questions</h1>
                <p class="mt-3 text-[15px] text-ink/70">Tidak menemukan jawabannya? Tanyakan langsung kepada kami.</p>
                @if ($wa)
                    <x-store.button class="mt-6" variant="secondary" :href="$wa" target="_blank" rel="noopener">Ask on WhatsApp <x-store.icon name="arrow-up-right" /></x-store.button>
                @endif
            </div>

            <div class="space-y-12">
                @forelse ($groups as $kelompok => $faqs)
                    <section>
                        <h2 class="text-xs uppercase tracking-wider text-accent">{{ $kelompok }}</h2>
                        <div class="mt-4 divide-y divide-ink/15 border-y border-ink/15">
                            @foreach ($faqs as $faq)
                                <div x-data="{ open: false }">
                                    <button type="button" @click="open = !open" :aria-expanded="open" class="flex w-full items-center justify-between gap-6 py-5 text-left">
                                        <span class="text-base font-medium text-ink">{{ $faq->question }}</span>
                                        <x-store.icon name="chevron-down" class="h-5 w-5 shrink-0 transition-transform" ::class="open && 'rotate-180'" />
                                    </button>
                                    <div x-show="open" x-cloak x-transition.opacity class="pb-6 pr-10 text-[15px] leading-relaxed text-ink/70">{!! nl2br(e($faq->answer)) !!}</div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <p class="bg-surface p-10 text-center text-sm text-ink/70">FAQ belum tersedia.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.store>
