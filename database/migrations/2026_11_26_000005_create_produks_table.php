<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produks', function (Blueprint $table) {
            $table->id();
            // restrict: kategori yang masih dipakai produk tidak bisa dihapus.
            $table->foreignId('kategori_id')->constrained('kategories')->restrictOnDelete();
            $table->string('nama_produk');
            $table->string('slug')->unique();
            $table->decimal('harga', 12, 2);
            $table->unsignedInteger('berat')->default(0)->comment('gram');
            $table->string('gambar_utama')->nullable();
            $table->string('video_url')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('bahan')->nullable();
            $table->text('perawatan')->nullable();
            $table->text('size_guide')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'is_featured']);
            $table->index('nama_produk');
            $table->index('harga');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnDelete();
            $table->string('image_path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['produk_id', 'sort_order']);
        });

        Schema::create('varian_produks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produk_id')->constrained('produks')->cascadeOnDelete();
            $table->string('ukuran', 50)->nullable();
            $table->string('warna', 50)->nullable();
            $table->string('sku', 64)->unique();
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('alert_at')->default(5);
            $table->timestamps();

            $table->unique(['produk_id', 'ukuran', 'warna']);
            $table->index('stok');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('varian_produks');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('produks');
    }
};
