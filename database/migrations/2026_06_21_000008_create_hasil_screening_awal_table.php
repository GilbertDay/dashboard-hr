<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('initial_screening_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('application_id')->unique();
            $table->decimal('cv_match_score', 5, 2);
            $table->integer('initial_rank')->nullable();
            $table->text('ai_reasoning');
            $table->jsonb('retrieval_context');
            $table->timestamp('evaluated_at');

            $table->foreign('application_id')->references('id')->on('applications')->onDelete('cascade');

            $table->index('initial_rank');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('initial_screening_results');
    }
};
