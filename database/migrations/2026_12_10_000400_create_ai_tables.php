<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key', 30)->unique();
            $table->string('name', 100);
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('ai_models', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('provider_id')->constrained('ai_providers')->cascadeOnDelete();
            $table->string('model_name', 100);
            $table->decimal('input_price_per_mtok', 10, 4);
            $table->decimal('output_price_per_mtok', 10, 4);
            $table->json('capabilities')->nullable();
            $table->timestamps();
            $table->unique(['provider_id', 'model_name']);
        });

        Schema::create('ai_prompts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 50);
            $table->unsignedInteger('version');
            $table->text('template');
            $table->timestamps();
            $table->unique(['name', 'version']);
        });

        Schema::create('ai_generations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('task_type', 30)->index();
            $table->foreignUlid('provider_id')->constrained('ai_providers')->restrictOnDelete();
            $table->foreignUlid('model_id')->constrained('ai_models')->restrictOnDelete();
            $table->foreignUlid('prompt_id')->constrained('ai_prompts')->restrictOnDelete();
            $table->json('input');
            $table->longText('output')->nullable();
            $table->string('status', 20)->default('queued')->index();
            $table->string('stop_reason', 30)->nullable();
            $table->decimal('estimated_cost_idr', 14, 2)->default(0);
            $table->foreignUlid('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('generation_id')->nullable()->constrained('ai_generations')->nullOnDelete();
            $table->foreignUlid('provider_id')->constrained('ai_providers')->restrictOnDelete();
            $table->foreignUlid('model_id')->constrained('ai_models')->restrictOnDelete();
            $table->unsignedInteger('input_tokens');
            $table->unsignedInteger('output_tokens');
            $table->decimal('cost_usd', 12, 6);
            $table->decimal('cost_idr', 14, 2);
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('ai_jobs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('generation_id')->constrained('ai_generations')->cascadeOnDelete();
            $table->string('job_status', 20);
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_jobs');
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_generations');
        Schema::dropIfExists('ai_prompts');
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('ai_providers');
    }
};
