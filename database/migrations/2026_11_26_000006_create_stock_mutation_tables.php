<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['barang_masuks', 'barang_keluars'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                // restrict: riwayat mutasi tidak ikut terhapus bersama varian.
                $table->foreignId('varian_produk_id')->constrained('varian_produks')->restrictOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedInteger('jumlah');
                $table->date('tanggal');
                $table->string('catatan')->nullable();
                // manual | order | order_batal (audit reservasi/pengembalian stok order)
                $table->string('sumber', 20)->default('manual');
                $table->unsignedBigInteger('order_id')->nullable();
                $table->timestamps();

                $table->index(['varian_produk_id', 'tanggal']);
                $table->index('order_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_keluars');
        Schema::dropIfExists('barang_masuks');
    }
};
