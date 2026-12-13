<x-layouts.store title="Checkout">
    <div class="mx-auto max-w-[1440px] px-6 py-10 lg:px-16 lg:py-14">
        <p class="text-xs uppercase tracking-[0.16em] text-accent">Your bag</p>
        <h1 class="mt-2 font-display text-4xl text-ink">Checkout</h1>
        <p class="mt-2 text-sm text-ink/60">Add your contact and delivery details to place your order.</p>

        @if ($errors->any())
            <div class="mt-6 border border-red-700/25 bg-white px-4 py-3 text-sm text-red-700" role="alert">
                <p class="font-medium">We couldn't complete checkout.</p>
                <ul class="mt-2 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_390px]">
            @csrf
            <div class="space-y-6">
                <section class="border border-ink/15 bg-white p-5 sm:p-7">
                    <h2 class="font-display text-2xl">Contact information</h2>
                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm">Full name
                            <input name="nama_pembeli" value="{{ old('nama_pembeli', auth()->user()->name) }}" required maxlength="255" autocomplete="name" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('nama_pembeli')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm">Email
                            <input name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" autocomplete="email" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('email')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm sm:col-span-2">Contact phone
                            <input name="phone" type="tel" value="{{ old('phone') }}" required maxlength="30" autocomplete="tel" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('phone')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                    </div>
                </section>

                <section class="border border-ink/15 bg-white p-5 sm:p-7">
                    <h2 class="font-display text-2xl">Delivery address</h2>
                    @if ($addresses->isNotEmpty())
                        <label class="mt-5 block text-sm">Use a saved address
                            <select name="address_id" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                                <option value="">Enter a new address below</option>
                                @foreach ($addresses as $address)
                                    <option value="{{ $address->id }}" @selected((string) old('address_id', $defaultAddress?->id) === (string) $address->id)>
                                        {{ $address->label }} · {{ $address->nama_penerima }} · {{ $address->kota }}, {{ $address->provinsi }}{{ $address->is_default ? ' · Default' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('address_id')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <p class="mt-3 text-xs text-ink/55">Or enter a different delivery address below.</p>
                    @endif

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <label class="block text-sm">Address label
                            <input name="label" value="{{ old('label', 'Home') }}" maxlength="50" placeholder="Home, office..." class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('label')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm">Recipient name
                            <input name="nama_penerima" value="{{ old('nama_penerima', auth()->user()->name) }}" maxlength="255" autocomplete="shipping name" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('nama_penerima')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm">Recipient phone
                            <input name="phone_penerima" type="tel" value="{{ old('phone_penerima') }}" maxlength="30" autocomplete="shipping tel" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('phone_penerima')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm">City
                            <input name="kota" value="{{ old('kota') }}" maxlength="100" autocomplete="shipping address-level2" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('kota')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm">Province
                            <input name="provinsi" value="{{ old('provinsi', $defaultAddress?->provinsi) }}" maxlength="100" autocomplete="shipping address-level1" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('provinsi')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm">Postal code
                            <input name="kode_pos" value="{{ old('kode_pos') }}" inputmode="numeric" pattern="[0-9]{5,10}" autocomplete="shipping postal-code" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            @error('kode_pos')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm sm:col-span-2">Full address
                            <textarea name="alamat" rows="3" maxlength="500" autocomplete="shipping street-address" class="mt-2 block w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">{{ old('alamat') }}</textarea>
                            @error('alamat')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                        </label>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-3">
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="save_address" value="1" @checked(old('save_address')) class="border-ink/30 text-accent focus:ring-accent">
                            Save this address to my account
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="is_default" value="1" @checked(old('is_default')) class="border-ink/30 text-accent focus:ring-accent">
                            Make it my default address
                        </label>
                    </div>
                </section>

                <section class="border border-ink/15 bg-white p-5 sm:p-7">
                    <h2 class="font-display text-2xl">Shipping method</h2>
                    <p class="mt-2 text-sm text-ink/60">Rates are calculated from the total package weight of {{ number_format($weightGrams) }} g. Region-specific rates take priority over nationwide rates.</p>
                    <label class="mt-5 block text-sm">Available shipping rates
                        <select name="shipping_rate_id" required class="mt-2 block h-12 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
                            <option value="">Choose a shipping rate</option>
                            @foreach ($shippingRates as $rate)
                                <option value="{{ $rate['id'] }}" @selected((string) old('shipping_rate_id', $initialRateId) === (string) $rate['id'])>
                                    {{ $rate['carrier'] }} · {{ $rate['service'] }} — {{ $rate['province'] === '*' ? 'All provinces' : $rate['province'] }} — {{ \App\Support\Money::idr($rate['amount']) }}@if ($rate['estimate']) ({{ $rate['estimate'] }})@endif
                                </option>
                            @endforeach
                        </select>
                        @error('shipping_rate_id')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
                    </label>
                    @if ($shippingRates->isEmpty())
                        <p class="mt-3 text-sm text-red-700">There are no active shipping rates. Please contact the store before placing your order.</p>
                    @endif
                </section>

                <section class="border border-ink/15 bg-white p-5 sm:p-7">
                    <label for="catatan" class="block font-display text-2xl">Order note <span class="font-sans text-sm font-normal text-ink/55">(optional)</span></label>
                    <textarea id="catatan" name="catatan" rows="3" maxlength="2000" class="mt-4 block w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">{{ old('catatan') }}</textarea>
                </section>
            </div>

            <aside class="h-fit border border-ink/15 bg-surface p-5 sm:p-7 lg:sticky lg:top-6" aria-label="Order summary">
                <h2 class="font-display text-2xl">Order summary</h2>
                <ul class="mt-5 space-y-4">
                    @foreach ($items as $item)
                        <li class="flex justify-between gap-4 text-sm">
                            <span>{{ $item->varian->produk->nama_produk }} <span class="text-ink/55">× {{ $item->qty }}</span></span>
                            <span class="shrink-0">{{ \App\Support\Money::idr((int) round((float) $item->varian->produk->harga) * $item->qty) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-5 space-y-3 border-t border-ink/15 pt-5 text-sm">
                    <div class="flex justify-between"><dt class="text-ink/65">Subtotal</dt><dd>{{ \App\Support\Money::idr($subtotal) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-ink/65">Shipping</dt><dd class="text-right">See selected rate</dd></div>
                    <div class="flex justify-between border-t border-ink/15 pt-4 text-base font-medium"><dt>Total</dt><dd>{{ \App\Support\Money::idr($subtotal) }} + shipping</dd></div>
                </dl>
                <button type="submit" @disabled($shippingRates->isEmpty()) class="mt-6 w-full bg-accent px-5 py-3.5 text-sm font-medium text-white hover:bg-accent/90 disabled:cursor-not-allowed disabled:opacity-50">Place order & continue to payment</button>
                <p class="mt-3 text-center text-xs text-ink/55">Prices and stock are checked again before your order is placed.</p>
                <a href="{{ route('bag.index') }}" class="mt-4 block text-center text-sm underline underline-offset-4">Back to bag</a>
            </aside>
        </form>
    </div>
</x-layouts.store>
