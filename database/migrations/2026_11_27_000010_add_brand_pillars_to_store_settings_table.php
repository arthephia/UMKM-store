<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            // [{"title": "...", "text": "..."}, ...] — 3 brand pillars (homepage & Our Story)
            $table->json('brand_pillars')->nullable()->after('operational_info');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->dropColumn('brand_pillars');
        });
    }
};
