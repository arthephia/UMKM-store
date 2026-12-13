@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-12 rounded-none border border-ink/15 bg-white px-4 text-[15px] text-ink placeholder:text-ink/50 focus:border-accent focus:ring-accent disabled:opacity-60']) }}>
