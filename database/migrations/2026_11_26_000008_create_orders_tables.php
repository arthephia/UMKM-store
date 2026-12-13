<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_code', 30)->unique();
            $table->string('nama_pembeli');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('nama_penerima')->nullable();
            $table->string('phone_penerima', 30)->nullable();
            $table->text('alamat');
            $table->string('provinsi', 100);
            $table->string('kota', 100);
            $table->string('kode_pos', 10);
            $table->text('catatan')->nullable();
            $table->string('kurir', 50)->nullable();
            $table->string('layanan_kurir', 100)->nullable();
            $table->string('nomor_resi', 100)->nullable();
            $table->unsignedInteger('berat_total')->default(0)->comment('gram');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('ongkir', 12, 2)->default(0);
            $table->decimal('total', 12, 2);

            $table->string('midtrans_order_id', 64)->nullable()->unique();
            $table->string('snap_token')->nullable();
            $table->text('snap_redirect_url')->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->string('payment_type', 50)->nullable();
            $table->string('fraud_status', 30)->nullable();
            $table->timestamp('transaction_time')->nullable();
            $table->timestamp('settlement_time')->nullable();

            $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending');
            $table->enum('status', ['pending', 'processing', 'shipped', 'completed', 'cancelled'])->default('pending');
            // Penanda idempotensi: stok yang direservasi saat order dibuat hanya dikembalikan satu kali.
            $table->timestamp('stock_restored_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'payment_status']);
            $table->index('created_at');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('varian_produk_id')->nullable()->constrained('varian_produks')->nullOnDelete();
            // Snapshot: riwayat tidak berubah ketika produk diedit/dihapus.
            $table->string('nama_produk');
            $table->string('sku', 64);
            $table->string('ukuran', 50)->nullable();
            $table->string('warna', 50)->nullable();
            $table->string('gambar')->nullable();
            $table->unsignedInteger('qty');
            $table->decimal('harga', 12, 2);
            $table->decimal('subtotal', 12, 2);
            // Packing checklist admin.
            $table->boolean('is_packed')->default(false);
            $table->timestamp('packed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->string('provinsi', 100)->comment('"*" = semua wilayah');
            $table->string('kurir', 50);
            $table->string('layanan', 100);
            $table->decimal('tarif_per_kg', 12, 2);
            $table->decimal('tarif_minimum', 12, 2)->default(0);
            $table->string('estimasi', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['provinsi', 'kurir', 'layanan']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
