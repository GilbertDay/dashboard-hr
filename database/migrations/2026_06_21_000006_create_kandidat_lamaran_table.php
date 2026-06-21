<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('candidate_id');
            $table->uuid('position_id');
            $table->string('cv_file_path', 255);
            // 'screening' | 'assessment' | 'final_scoring' | 'completed' | 'rejected'
            $table->string('stage_status', 30)->default('screening');
            $table->timestamp('applied_at');

            $table->foreign('candidate_id')->references('id')->on('candidates')->onDelete('restrict');
            $table->foreign('position_id')->references('id')->on('positions')->onDelete('restrict');

            $table->index('candidate_id');
            $table->index('position_id');
            $table->index('stage_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
