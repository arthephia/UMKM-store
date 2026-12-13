@props(['active'])

<aside class="bg-ink px-5 py-6 text-white lg:sticky lg:top-6 lg:h-fit">
    <a href="{{ route('dashboard') }}" class="block border-b border-white/15 pb-5">
        <span class="font-display text-3xl tracking-wide">{{ $store->store_name }}</span>
        <span class="mt-1 block text-[10px] uppercase tracking-[0.2em] text-white/55">Your account</span>
    </a>

    <div class="mt-5 border-b border-white/15 pb-5">
        <p class="text-sm font-medium">{{ auth()->user()->name }}</p>
        <p class="mt-1 break-all text-xs text-white/55">{{ auth()->user()->email }}</p>
    </div>

    <nav class="mt-5 flex flex-wrap gap-1 lg:flex-col" aria-label="Account navigation">
        @foreach ([
            ['Overview', 'dashboard', 'dashboard'],
            ['My orders', 'orders.index', 'orders'],
            ['Profile & addresses', 'profile.edit', 'profile'],
        ] as [$label, $route, $key])
            <a href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif @class([
                'block px-3 py-2.5 text-sm transition hover:bg-white/10',
                'bg-white/15 text-white' => $active === $key,
                'text-white/70' => $active !== $key,
            ])>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mt-5 border-t border-white/15 pt-4">
        <a href="{{ route('home') }}" class="block py-2 text-sm text-white/70 hover:text-white">Continue shopping</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="py-2 text-sm text-white/70 hover:text-white">Log out</button>
        </form>
    </div>
</aside>
