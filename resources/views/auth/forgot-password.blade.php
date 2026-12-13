<x-guest-layout heading="Forgot your password?" subtitle="Enter your email and we will send you a link to choose a new one.">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">{{ __('Email Password Reset Link') }}</x-primary-button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="font-medium text-ink underline underline-offset-4">{{ __('Back to log in') }}</a>
    </x-slot:footer>
</x-guest-layout>
