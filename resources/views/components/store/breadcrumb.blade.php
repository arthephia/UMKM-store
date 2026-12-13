{{-- $items: ['Home' => url, 'Shop' => url, 'Halaman ini' => null] --}}
@props(['items' => []])
<nav aria-label="Breadcrumb" class="text-xs text-ink/70">
    <ol class="flex flex-wrap items-center gap-x-1.5">
        @foreach ($items as $label => $url)
            <li class="flex items-center gap-x-1.5">
                @if ($url)
                    <a href="{{ $url }}" class="hover:text-ink">{{ $label }}</a>
                    <span aria-hidden="true">/</span>
                @else
                    <span aria-current="page" class="text-ink">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
