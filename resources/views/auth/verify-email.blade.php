<x-guest-layout heading="Verify your email" subtitle="Check your inbox for the verification link we just sent. You need a verified email to check out and view orders.">
    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 text-sm font-medium text-accent" role="status">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <p class="text-sm leading-relaxed text-ink/70">{{ __("Didn't receive the email? We can send you another.") }}</p>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button>{{ __('Resend Verification Email') }}</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-ink/70 underline underline-offset-4 hover:text-ink">{{ __('Log Out') }}</button>
        </form>
    </div>
</x-guest-layout>
