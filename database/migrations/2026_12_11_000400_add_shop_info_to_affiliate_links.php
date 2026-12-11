<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Satu produk bisa dijual beberapa toko: simpan nama toko, label toko, dan harga per toko. */
    public function up(): void
    {
        Schema::table('affiliate_links', function (Blueprint $table) {
            $table->string('shop_name', 120)->nullable()->after('label');
            $table->string('shop_badge', 20)->nullable()->after('shop_name');
            $table->timestamp('shop_checked_at')->nullable()->after('shop_badge');
            $table->decimal('price', 14, 2)->nullable()->after('shop_checked_at');
            $table->timestamp('price_checked_at')->nullable()->after('price');
        });
    }

    public function down(): void
    {
        Schema::table('affiliate_links', function (Blueprint $table) {
            $table->dropColumn(['shop_name', 'shop_badge', 'shop_checked_at', 'price', 'price_checked_at']);
        });
    }
};
