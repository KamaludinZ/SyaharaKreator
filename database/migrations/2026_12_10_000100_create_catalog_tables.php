<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('parent_id')->nullable()->index();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('categories')->nullOnDelete();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('product_attributes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained()->cascadeOnDelete();
            $table->string('attribute_name');
            $table->string('attribute_value');
            $table->timestamps();
        });

        Schema::create('product_prices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 15, 2);
            $table->string('currency', 3)->default('IDR');
            $table->string('source');
            $table->timestamp('checked_at');
            $table->timestamps();
        });

        Schema::create('product_sources', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained()->cascadeOnDelete();
            $table->string('source_url', 2048);
            $table->string('source_type', 30);
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('affiliate_programs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('status', 20)->default('active')->index();
            $table->string('terms_url', 2048)->nullable();
            $table->json('allowed_hosts')->nullable();
            $table->timestamps();
        });

        Schema::create('affiliate_links', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('program_id')->constrained('affiliate_programs')->restrictOnDelete();
            $table->string('label')->nullable();
            $table->string('affiliate_url', 2048);
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('affiliate_clicks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('affiliate_link_id')->constrained()->cascadeOnDelete();
            $table->ulid('article_id')->nullable()->index();
            $table->string('referrer', 2048)->nullable();
            $table->timestamp('clicked_at')->index();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50);
            $table->string('entity_type', 100)->nullable();
            $table->string('entity_id', 26)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['site_settings', 'activity_logs', 'affiliate_clicks', 'affiliate_links', 'affiliate_programs',
            'product_sources', 'product_prices', 'product_attributes', 'products', 'brands', 'categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
