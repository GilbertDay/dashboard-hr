<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_weights', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('position_id')->unique();
            $table->decimal('cv_weight', 5, 2)->nullable();
            $table->decimal('psychotest_weight', 5, 2)->nullable();
            $table->decimal('technical_weight', 5, 2)->nullable();
            $table->decimal('interview_weight', 5, 2)->nullable();
            $table->decimal('cv_min_threshold', 5, 2)->nullable();
            $table->decimal('psychotest_min_threshold', 5, 2)->nullable();
            $table->decimal('technical_min_threshold', 5, 2)->nullable();
            $table->string('qdrant_point_id', 100)->nullable();
            $table->timestamp('updated_at');

            $table->foreign('position_id')->references('id')->on('positions')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_weights');
    }
};
