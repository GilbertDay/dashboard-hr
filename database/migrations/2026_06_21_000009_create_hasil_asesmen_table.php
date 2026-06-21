<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('application_id')->unique();
            $table->uuid('input_by_hr_id');
            $table->decimal('psychotest_score', 5, 2)->nullable();
            $table->decimal('technical_score', 5, 2)->nullable();
            $table->decimal('interview_score', 5, 2)->nullable();
            $table->text('hr_notes')->nullable();
            $table->timestamp('test_date');

            $table->foreign('application_id')->references('id')->on('applications')->onDelete('cascade');
            $table->foreign('input_by_hr_id')->references('id')->on('hr_users')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_results');
    }
};
