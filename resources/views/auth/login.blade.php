<x-guest-layout heading="Welcome back." subtitle="Sign in to view your orders and saved addresses.">
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-2 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a class="text-xs text-ink/70 underline underline-offset-4 hover:text-ink" href="{{ route('password.request') }}">
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
            </div>
            <x-text-input id="password" class="mt-2 block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember_me" class="flex cursor-pointer items-center gap-3 text-sm text-ink">
            <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded-none border-ink/30 text-accent focus:ring-accent">
            {{ __('Remember me') }}
        </label>

        <x-primary-button class="w-full gap-2">{{ __('Sign in') }} <x-store.icon name="arrow-right" /></x-primary-button>
    </form>

    @if (Route::has('register'))
        <x-slot:footer>
            {{ __("Don't have an account?") }}
            <a href="{{ route('register') }}" class="font-medium text-ink underline underline-offset-4">{{ __('Create one') }}</a>
        </x-slot:footer>
    @endif
</x-guest-layout>
