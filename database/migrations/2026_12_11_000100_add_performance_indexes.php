<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PostgreSQL tidak otomatis membuat index untuk foreign key.
 * Index ini mempercepat halaman produk, artikel, analytics, dan Studio saat data sudah besar.
 */
return new class extends Migration
{
    private array $indexes = [
        'products' => [['category_id', 'status'], ['brand_id'], ['updated_at']],
        'product_attributes' => [['product_id']],
        'product_prices' => [['product_id', 'checked_at']],
        'product_sources' => [['product_id']],
        'affiliate_links' => [['product_id'], ['program_id'], ['checked_at']],
        'affiliate_clicks' => [['affiliate_link_id', 'clicked_at']],
        'articles' => [['category_id', 'status'], ['author_id'], ['status', 'published_at'], ['updated_at']],
        'article_products' => [['product_id']],
        'article_tags' => [['tag_id']],
        'activity_logs' => [['user_id'], ['created_at']],
        'affiliate_conversions' => [['reported_at']],
        'ai_generations' => [['user_id', 'created_at'], ['created_at']],
        'ai_usage_logs' => [['generation_id']],
        'ai_jobs' => [['generation_id']],
        'research_keywords' => [['project_id']],
        'research_results' => [['project_id'], ['generation_id']],
        'media' => [['created_at']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $sets) {
            Schema::table($table, function (Blueprint $t) use ($sets) {
                foreach ($sets as $columns) {
                    $t->index($columns);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $sets) {
            Schema::table($table, function (Blueprint $t) use ($sets) {
                foreach ($sets as $columns) {
                    $t->dropIndex($columns);
                }
            });
        }
    }
};
