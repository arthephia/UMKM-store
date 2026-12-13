<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex h-12 items-center justify-center bg-accent px-5 text-sm font-medium text-white transition-colors hover:bg-accent/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-bg disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
