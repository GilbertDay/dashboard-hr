<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alternative_positions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('application_id');
            $table->uuid('position_id');
            $table->decimal('similarity_score', 5, 2);
            $table->text('recommendation_reason');

            $table->foreign('application_id')->references('id')->on('applications')->onDelete('cascade');
            $table->foreign('position_id')->references('id')->on('positions')->onDelete('cascade');

            $table->index('application_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alternative_positions');
    }
};
