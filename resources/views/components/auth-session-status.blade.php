@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'text-sm font-medium text-accent']) }} role="status">
        {{ $status }}
    </div>
@endif
