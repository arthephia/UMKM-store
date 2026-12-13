<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 100)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            // "user:{id}" atau "session:{id}". MySQL menganggap NULL tidak sama pada UNIQUE,
            // jadi keunikan dijaga lewat kolom ini + varian.
            $table->string('owner_key', 120);
            $table->foreignId('varian_produk_id')->constrained('varian_produks')->cascadeOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->timestamps();

            $table->unique(['owner_key', 'varian_produk_id']);
            $table->index('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
