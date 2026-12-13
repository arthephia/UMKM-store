<section class="space-y-6">
    <header>
        <h2 class="font-display text-2xl text-ink">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-ink/60">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')" class="mt-4 border border-red-700/30 px-4 py-2 text-sm text-red-700 hover:bg-red-50">{{ __('Delete Account') }}</button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="bg-bg p-6">
            @csrf
            @method('delete')

            <h2 class="font-display text-2xl text-ink">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-ink/60">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            <div class="mt-6">
                <label for="password" class="sr-only">{{ __('Password') }}</label>
                <input id="password" name="password" type="password" class="mt-1 block h-11 w-3/4 border-ink/15 bg-white text-sm focus:border-accent focus:ring-accent" placeholder="{{ __('Password') }}">

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <button type="button" x-on:click="$dispatch('close')" class="border border-ink/20 px-4 py-2 text-sm hover:bg-surface">
                    {{ __('Cancel') }}
                </button>

                <button type="submit" class="ms-3 bg-red-700 px-4 py-2 text-sm text-white hover:bg-red-800">
                    {{ __('Delete Account') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
