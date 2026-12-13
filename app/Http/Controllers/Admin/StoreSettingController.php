<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'store' => StoreSetting::current(),
            'presets' => config('theme.presets'),
            'typographies' => config('theme.typography'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'hero_title' => ['nullable', 'string', 'max:255'],
            'announcement_text' => ['nullable', 'string', 'max:255'],
            'story_content' => ['nullable', 'string', 'max:20000'],
            'operational_info' => ['nullable', 'string', 'max:5000'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'theme_preset' => ['required', Rule::in(array_merge(array_keys(config('theme.presets')), ['custom']))],
            'typography' => ['required', Rule::in(array_keys(config('theme.typography')))],
            'bg_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'surface_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'ink_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo_url' => ['nullable', 'string', 'max:255'],
            'hero_image' => ['nullable', 'string', 'max:255'],
            'about_image' => ['nullable', 'string', 'max:255'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'hero_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'about_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
            'social_media' => ['nullable', 'array'],
            'social_media.*' => ['nullable', 'url', 'max:255'],
            'brand_pillars' => ['required', 'array', 'size:3'],
            'brand_pillars.*.title' => ['required', 'string', 'max:100'],
            'brand_pillars.*.text' => ['nullable', 'string', 'max:500'],
        ]);

        unset($data['logo_file'], $data['hero_file'], $data['about_file']);
        $preset = config('theme.presets.'.$data['theme_preset']);
        if ($preset) {
            $data['bg_color'] = $preset['bg_color'];
            $data['surface_color'] = $preset['surface_color'];
            $data['ink_color'] = $preset['ink_color'];
            $data['accent_color'] = $preset['accent_color'];
        }

        $data['social_media'] = array_filter($data['social_media'] ?? [], fn ($url) => filled($url));

        $store = StoreSetting::current();
        foreach ([
            'logo_file' => 'logo_url',
            'hero_file' => 'hero_image',
            'about_file' => 'about_image',
        ] as $fileField => $pathField) {
            if ($request->hasFile($fileField)) {
                $data[$pathField] = $request->file($fileField)->store('store', 'public');
            }
        }

        $store->update($data);

        return to_route('admin.settings.edit')->with('status', 'Pengaturan toko berhasil disimpan.');
    }
}
