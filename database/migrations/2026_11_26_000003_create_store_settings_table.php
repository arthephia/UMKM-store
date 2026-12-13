<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('store_name')->default('Nama Toko');
            $table->string('tagline')->nullable();
            $table->string('logo_url')->nullable();
            $table->string('hero_image')->nullable();
            // Tambahan di luar daftar kolom spesifikasi (dibutuhkan fitur Store Settings & homepage):
            $table->string('hero_title')->nullable();
            $table->string('about_image')->nullable();
            $table->string('theme_preset', 40)->default('editorial-forest');
            $table->string('bg_color', 7)->default('#FAF9F6');
            $table->string('surface_color', 7)->default('#F3F1EC');
            $table->string('ink_color', 7)->default('#1C1E1B');
            $table->string('accent_color', 7)->default('#435747');
            $table->string('typography', 40)->default('inter');
            $table->string('whatsapp_number', 30)->nullable();
            $table->string('contact_email')->nullable();
            $table->text('address')->nullable();
            $table->json('social_media')->nullable();
            $table->text('story_content')->nullable();
            $table->text('operational_info')->nullable();
            $table->string('announcement_text')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
