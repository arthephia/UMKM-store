@props(['address' => null])

<div class="grid gap-4 sm:grid-cols-2">
    <label class="block text-sm">Address label
        <input name="label" value="{{ old('label', $address?->label) }}" required maxlength="50" placeholder="Home, office..." class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
        @error('label')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm">Recipient name
        <input name="nama_penerima" value="{{ old('nama_penerima', $address?->nama_penerima) }}" required maxlength="255" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
        @error('nama_penerima')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm">Phone number
        <input name="phone" value="{{ old('phone', $address?->phone) }}" required maxlength="20" inputmode="tel" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
        @error('phone')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm">City
        <input name="kota" value="{{ old('kota', $address?->kota) }}" required maxlength="100" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
        @error('kota')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm">Province
        <input name="provinsi" value="{{ old('provinsi', $address?->provinsi) }}" required maxlength="100" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
        @error('provinsi')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm">Postal code
        <input name="kode_pos" value="{{ old('kode_pos', $address?->kode_pos) }}" required inputmode="numeric" pattern="[0-9]{5,10}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">
        @error('kode_pos')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
    </label>
    <label class="block text-sm sm:col-span-2">Full address
        <textarea name="alamat" required maxlength="500" rows="3" class="mt-2 block w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent">{{ old('alamat', $address?->alamat) }}</textarea>
        @error('alamat')<span class="mt-1 block text-xs text-red-700">{{ $message }}</span>@enderror
    </label>
</div>

<label class="mt-4 inline-flex items-center gap-2 text-sm">
    <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address?->is_default)) class="border-ink/30 text-accent focus:ring-accent">
    Set as default address
</label>
