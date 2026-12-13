<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex h-12 items-center justify-center border border-ink/15 bg-bg px-5 text-sm font-medium text-ink transition-colors hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-bg disabled:cursor-not-allowed disabled:opacity-50']) }}>
    {{ $slot }}
</button>
