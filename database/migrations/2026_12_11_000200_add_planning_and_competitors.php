<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kalender konten: rencana tanggal tayang & penanggung jawab.
        Schema::table('articles', function (Blueprint $table) {
            $table->date('planned_at')->nullable()->index();
            $table->foreignUlid('assigned_to')->nullable()->index()->constrained('users')->nullOnDelete();
        });

        Schema::create('research_competitors', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->index()->constrained('research_projects')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('url', 2048)->nullable();
            $table->text('notes')->nullable();
            $table->date('observed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_competitors');
        Schema::table('articles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn('planned_at');
        });
    }
};
