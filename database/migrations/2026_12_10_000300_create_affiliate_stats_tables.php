<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('click_daily_stats', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->date('date');
            $table->foreignUlid('link_id')->constrained('affiliate_links')->cascadeOnDelete();
            $table->unsignedInteger('clicks');
            $table->timestamps();
            $table->unique(['date', 'link_id']);
        });

        Schema::create('affiliate_conversions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('program_id')->constrained('affiliate_programs')->restrictOnDelete();
            $table->string('order_reference', 100);
            $table->decimal('order_value', 15, 2)->nullable();
            $table->decimal('commission', 15, 2);
            $table->string('status', 20)->default('pending')->index();
            $table->date('reported_at');
            $table->string('note', 500)->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['program_id', 'order_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affiliate_conversions');
        Schema::dropIfExists('click_daily_stats');
    }
};
