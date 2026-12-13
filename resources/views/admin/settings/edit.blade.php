<x-layouts.admin title="Pengaturan toko">
    <div><p class="text-xs uppercase tracking-[0.16em] text-accent">Tampilan toko</p><h1 class="mt-2 font-display text-4xl">Pengaturan toko</h1><p class="mt-2 text-sm text-ink/60">Atur identitas, konten, dan tema visual toko Common.</p></div>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="mt-7 space-y-6">
        @csrf @method('PUT')
        <section class="grid gap-5 border border-ink/10 bg-bg p-5 sm:grid-cols-2 sm:p-7">
            <div class="sm:col-span-2"><p class="text-xs uppercase tracking-wider text-ink/55">Identitas</p><h2 class="mt-1 font-display text-2xl">Detail merek</h2></div>
            <label class="text-sm">Nama toko<input name="store_name" value="{{ old('store_name', $store->store_name) }}" required class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent"></label>
            <label class="text-sm">Tagline<input name="tagline" value="{{ old('tagline', $store->tagline) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent"></label>
            <label class="text-sm sm:col-span-2">Bar pengumuman<input name="announcement_text" value="{{ old('announcement_text', $store->announcement_text) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm focus:border-accent focus:ring-accent"></label>
            <label class="text-sm">Path / URL logo<input name="logo_url" value="{{ old('logo_url', $store->logo_url) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm"></label>
            <label class="text-sm">Unggah logo<input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm"></label>
            <label class="text-sm">Path / URL gambar banner<input name="hero_image" value="{{ old('hero_image', $store->hero_image) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm"></label>
            <label class="text-sm">Unggah gambar banner<input type="file" name="hero_file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm"></label>
            <label class="text-sm">Path / URL gambar tentang toko<input name="about_image" value="{{ old('about_image', $store->about_image) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm"></label>
            <label class="text-sm">Unggah gambar tentang toko<input type="file" name="about_file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm"></label>
            <label class="text-sm sm:col-span-2">Judul banner<input name="hero_title" value="{{ old('hero_title', $store->hero_title) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm"></label>
            <label class="text-sm sm:col-span-2">Cerita toko<textarea name="story_content" rows="5" class="mt-2 block w-full border-ink/15 bg-bg text-sm">{{ old('story_content', $store->story_content) }}</textarea></label>
        </section>

        <section class="grid gap-5 border border-ink/10 bg-bg p-5 sm:grid-cols-2 sm:p-7">
            <div class="sm:col-span-2"><p class="text-xs uppercase tracking-wider text-ink/55">Kontak</p><h2 class="mt-1 font-display text-2xl">Informasi kontak toko</h2></div>
            <label class="text-sm">Nomor WhatsApp<input name="whatsapp_number" value="{{ old('whatsapp_number', $store->whatsapp_number) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm"></label>
            <label class="text-sm">Email kontak<input type="email" name="contact_email" value="{{ old('contact_email', $store->contact_email) }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm"></label>
            <label class="text-sm sm:col-span-2">Alamat toko<textarea name="address" rows="2" class="mt-2 block w-full border-ink/15 bg-bg text-sm">{{ old('address', $store->address) }}</textarea></label>
            <label class="text-sm sm:col-span-2">Jam buka / informasi operasional<textarea name="operational_info" rows="3" class="mt-2 block w-full border-ink/15 bg-bg text-sm">{{ old('operational_info', $store->operational_info) }}</textarea></label>
            @foreach (['instagram' => 'Instagram URL', 'tiktok' => 'TikTok URL', 'facebook' => 'Facebook URL'] as $key => $label)
                <label class="text-sm">{{ $label }}<input type="url" name="social_media[{{ $key }}]" value="{{ old('social_media.'.$key, $store->social_media[$key] ?? '') }}" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm"></label>
            @endforeach
        </section>

        <section class="border border-ink/10 bg-bg p-5 sm:p-7">
            <div><p class="text-xs uppercase tracking-wider text-ink/55">Sistem desain</p><h2 class="mt-1 font-display text-2xl">Tema</h2></div>
            @php
                $themeData = [
                    'preset' => old('theme_preset', $store->theme_preset),
                    'bg' => old('bg_color', $store->bg_color),
                    'surface' => old('surface_color', $store->surface_color),
                    'ink' => old('ink_color', $store->ink_color),
                    'accent' => old('accent_color', $store->accent_color),
                ];
            @endphp
            <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" x-data="{ theme: @js($themeData), presets: @js($presets) }">
                <label class="text-sm">Preset warna
                    <select name="theme_preset" x-model="theme.preset" @change="if (presets[theme.preset]) { theme.bg = presets[theme.preset].bg_color; theme.surface = presets[theme.preset].surface_color; theme.ink = presets[theme.preset].ink_color; theme.accent = presets[theme.preset].accent_color }" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm">
                        @foreach ($presets as $key => $preset)<option value="{{ $key }}">{{ $preset['label'] }}</option>@endforeach
                        <option value="custom">Kustom</option>
                    </select>
                </label>
                @foreach (['bg' => 'Latar', 'surface' => 'Bidang', 'ink' => 'Teks', 'accent' => 'Aksen'] as $key => $label)
                    @php($field = $key.'_color')
                    <label class="text-sm">Warna {{ $label }}
                        <div class="mt-2 flex h-11 border border-ink/15">
                            <input type="color" x-model="theme.{{ $key }}" @input="theme.preset = 'custom'" class="h-full w-12 border-0 bg-transparent p-1">
                            <input name="{{ $field }}" x-model="theme.{{ $key }}" required class="min-w-0 flex-1 border-0 bg-bg font-mono text-sm">
                        </div>
                    </label>
                @endforeach
                <label class="text-sm">Tipografi
                    <select name="typography" class="mt-2 block h-11 w-full border-ink/15 bg-bg text-sm">
                        @foreach ($typographies as $key => $type)<option value="{{ $key }}" @selected(old('typography', $store->typography) === $key)>{{ $type['label'] }}</option>@endforeach
                    </select>
                </label>
            </div>
        </section>

        <section class="grid gap-4 border border-ink/10 bg-bg p-5 sm:grid-cols-3 sm:p-7">
            <div class="sm:col-span-3"><p class="text-xs uppercase tracking-wider text-ink/55">Beranda</p><h2 class="mt-1 font-display text-2xl">Poin utama merek</h2></div>
            @foreach (old('brand_pillars', $store->pillars()) as $index => $pillar)
                <div class="border border-ink/10 bg-[#f5f4f0] p-4">
                    <label class="text-sm">Judul<input name="brand_pillars[{{ $index }}][title]" value="{{ $pillar['title'] }}" required class="mt-2 block h-10 w-full border-ink/15 bg-bg text-sm"></label>
                    <label class="mt-3 block text-sm">Deskripsi<textarea name="brand_pillars[{{ $index }}][text]" rows="3" class="mt-2 block w-full border-ink/15 bg-bg text-sm">{{ $pillar['text'] ?? '' }}</textarea></label>
                </div>
            @endforeach
        </section>

        <button class="bg-accent px-6 py-3 text-sm text-white hover:bg-accent/90">Simpan pengaturan toko</button>
    </form>
</x-layouts.admin>
