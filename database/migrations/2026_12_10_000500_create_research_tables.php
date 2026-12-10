<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_projects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 150);
            $table->string('niche', 150)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('research_keywords', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('research_projects')->cascadeOnDelete();
            $table->string('keyword', 200);
            $table->string('search_intent', 20)->nullable();
            // Metrik hanya boleh diisi bersama sumber + tanggal ukur (tidak boleh dikarang).
            $table->unsignedInteger('search_volume')->nullable();
            $table->unsignedTinyInteger('difficulty')->nullable();
            $table->string('source', 150)->nullable();
            $table->date('measured_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'keyword']);
        });

        Schema::create('research_results', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('research_projects')->cascadeOnDelete();
            $table->string('result_type', 30);
            $table->string('title', 200);
            $table->longText('data');
            $table->foreignUlid('generation_id')->nullable()->constrained('ai_generations')->nullOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_results');
        Schema::dropIfExists('research_keywords');
        Schema::dropIfExists('research_projects');
    }
};
