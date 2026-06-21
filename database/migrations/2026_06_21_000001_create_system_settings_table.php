<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->decimal('default_cv_threshold', 5, 2)->default(0);
            $table->decimal('default_psychotest_threshold', 5, 2)->default(0);
            $table->decimal('default_technical_threshold', 5, 2)->default(0);
            $table->decimal('default_cv_weight', 5, 2)->default(0);
            $table->decimal('default_psychotest_weight', 5, 2)->default(0);
            $table->decimal('default_technical_weight', 5, 2)->default(0);
            $table->decimal('default_interview_weight', 5, 2)->default(0);
            $table->timestamp('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
