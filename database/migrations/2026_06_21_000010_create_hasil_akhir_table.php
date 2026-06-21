<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('final_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('application_id')->unique();
            $table->decimal('final_score', 5, 2);
            $table->integer('final_rank')->nullable();
            // immutable after insert: 'highly_recommended' | 'recommended' | 'not_recommended'
            $table->string('system_category', 30);
            $table->string('final_category', 30);
            $table->boolean('threshold_failed')->default(false);
            $table->jsonb('failed_components')->nullable();
            $table->text('ai_final_reasoning');
            $table->jsonb('component_score_breakdown');
            $table->boolean('is_overridden')->default(false);
            $table->uuid('overridden_by_hr_id')->nullable();
            $table->text('override_reason')->nullable();
            $table->timestamp('evaluated_at');
            $table->timestamp('overridden_at')->nullable();

            $table->foreign('application_id')->references('id')->on('applications')->onDelete('cascade');
            $table->foreign('overridden_by_hr_id')->references('id')->on('hr_users')->onDelete('set null');

            $table->index('final_category');
            $table->index('final_rank');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('final_results');
    }
};
