<x-layouts.store title="Profile & addresses">
    <div class="mx-auto max-w-[1440px] px-6 py-10 lg:px-16 lg:py-14">
        <div class="grid gap-8 lg:grid-cols-[250px_minmax(0,1fr)]">
            <x-account.sidebar active="profile" />

            <main class="min-w-0">
                <p class="text-xs uppercase tracking-[0.16em] text-accent">Your account</p>
                <h1 class="mt-2 font-display text-4xl text-ink">Profile & addresses</h1>
                <p class="mt-2 text-sm text-ink/60">Manage your account details and saved delivery addresses.</p>

                @if (session('address_status'))
                    <p class="mt-6 border border-accent/25 bg-white px-4 py-3 text-sm text-accent" role="status">{{ session('address_status') }}</p>
                @elseif (session('status') === 'profile-updated')
                    <p class="mt-6 border border-accent/25 bg-white px-4 py-3 text-sm text-accent" role="status">Profile updated.</p>
                @endif

                @if ($errors->any())
                    <div class="mt-6 border border-red-700/25 bg-white px-4 py-3 text-sm text-red-700" role="alert">
                        <p class="font-medium">Please check the highlighted fields.</p>
                        <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <div class="mt-8 space-y-6">
                    <section class="border border-ink/15 bg-white p-5 sm:p-7">
                        @include('profile.partials.update-profile-information-form')
                    </section>

                    <section class="border border-ink/15 bg-white p-5 sm:p-7">
                        <h2 class="font-display text-2xl">Saved addresses</h2>
                        <p class="mt-1 text-sm text-ink/60">Choose a default address for a faster checkout.</p>

                        <details class="mt-5 border border-ink/15 bg-bg px-4 py-3" @if (! old('editing_address')) open @endif>
                            <summary class="cursor-pointer text-sm font-medium">Add a new address</summary>
                            <form method="POST" action="{{ route('addresses.store') }}" class="mt-4">
                                @csrf
                                <x-account.address-fields />
                                <button type="submit" class="mt-5 bg-accent px-5 py-3 text-sm font-medium text-white hover:bg-accent/90">Save address</button>
                            </form>
                        </details>

                        <div class="mt-5 space-y-4">
                            @forelse ($addresses as $address)
                                <article class="border border-ink/15 p-4 sm:p-5">
                                    <div class="flex flex-wrap items-start justify-between gap-4">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="font-medium">{{ $address->label }}</h3>
                                                @if ($address->is_default)
                                                    <span class="border border-accent/25 bg-surface px-2 py-1 text-[10px] uppercase tracking-[0.12em] text-accent">Default address</span>
                                                @endif
                                            </div>
                                            <p class="mt-2 text-sm">{{ $address->nama_penerima }} · {{ $address->phone }}</p>
                                            <p class="mt-1 text-sm text-ink/60">{{ $address->alamat }}, {{ $address->kota }}, {{ $address->provinsi }} {{ $address->kode_pos }}</p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-3">
                                            @unless ($address->is_default)
                                                <form method="POST" action="{{ route('addresses.default', $address) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-xs underline underline-offset-4">Set as default</button>
                                                </form>
                                            @endunless
                                            <form method="POST" action="{{ route('addresses.destroy', $address) }}" onsubmit="return confirm('Delete this saved address?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-red-700 underline underline-offset-4">Delete</button>
                                            </form>
                                        </div>
                                    </div>

                                    <details class="mt-4 border-t border-ink/10 pt-3" @if ((string) old('editing_address') === (string) $address->id) open @endif>
                                        <summary class="cursor-pointer text-sm font-medium">Edit address</summary>
                                        <form method="POST" action="{{ route('addresses.update', $address) }}" class="mt-4">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="editing_address" value="{{ $address->id }}">
                                            <x-account.address-fields :address="$address" />
                                            <button type="submit" class="mt-5 border border-ink/20 px-5 py-3 text-sm font-medium hover:bg-surface">Save changes</button>
                                        </form>
                                    </details>
                                </article>
                            @empty
                                <p class="border border-dashed border-ink/20 px-5 py-8 text-center text-sm text-ink/60">No saved addresses yet. Add one above to make checkout easier.</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="border border-ink/15 bg-white p-5 sm:p-7">
                        @include('profile.partials.update-password-form')
                    </section>

                    <section class="border border-red-700/20 bg-white p-5 sm:p-7">
                        @include('profile.partials.delete-user-form')
                    </section>
                </div>
            </main>
        </div>
    </div>
</x-layouts.store>
