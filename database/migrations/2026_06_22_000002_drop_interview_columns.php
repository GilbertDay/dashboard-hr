<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluation_weights', function (Blueprint $table) {
            $table->dropColumn('interview_weight');
        });

        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn('default_interview_weight');
        });

        Schema::table('assessment_results', function (Blueprint $table) {
            $table->dropColumn('interview_score');
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_weights', function (Blueprint $table) {
            $table->decimal('interview_weight', 5, 2)->nullable()->after('technical_weight');
        });

        Schema::table('system_settings', function (Blueprint $table) {
            $table->decimal('default_interview_weight', 5, 2)->default(0)->after('default_technical_weight');
        });

        Schema::table('assessment_results', function (Blueprint $table) {
            $table->decimal('interview_score', 5, 2)->nullable()->after('technical_score');
        });
    }
};
