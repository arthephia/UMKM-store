@props(['order'])

@php
    $currentStep = $order->trackingStep();
    $steps = ['Confirmed', 'Preparing', 'In Transit', 'Delivered'];
@endphp

@if ($currentStep)
    <ol class="grid grid-cols-4" aria-label="Order progress">
        @foreach ($steps as $step => $label)
            @php($stepNumber = $step + 1)
            <li class="relative flex flex-col items-center gap-2 text-center">
                @if (! $loop->last)
                    <span class="absolute left-[calc(50%+0.75rem)] top-3 h-px w-[calc(100%-1.5rem)] {{ $currentStep > $stepNumber ? 'bg-accent' : 'bg-ink/15' }}" aria-hidden="true"></span>
                @endif
                <span @if ($currentStep === $stepNumber) aria-current="step" @endif @class([
                    'relative z-10 flex h-6 w-6 items-center justify-center rounded-full text-[10px]',
                    'bg-accent text-white' => $currentStep >= $stepNumber,
                    'bg-surface text-ink/45' => $currentStep < $stepNumber,
                ])>{{ $currentStep > $stepNumber ? '✓' : $stepNumber }}</span>
                <span @class([
                    'text-[10px] leading-tight sm:text-xs',
                    'font-medium text-ink' => $currentStep >= $stepNumber,
                    'text-ink/45' => $currentStep < $stepNumber,
                ])>{{ $label }}</span>
            </li>
        @endforeach
    </ol>
@else
    <p class="text-sm text-ink/60">
        @if ($order->status === \App\Models\Order::STATUS_CANCELLED)
            This order was cancelled.
        @elseif ($order->payment_status === \App\Models\Order::PAYMENT_FAILED)
            Tracking is unavailable because the payment failed.
        @else
            Tracking will start after payment is confirmed.
        @endif
    </p>
@endif
