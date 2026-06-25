<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluation_weights', function (Blueprint $table) {
            $table->decimal('threshold_highly_recommended', 5, 2)->default(80)->after('technical_min_threshold');
        });

        Schema::table('system_settings', function (Blueprint $table) {
            $table->decimal('default_threshold_highly_recommended', 5, 2)->default(80)->after('default_technical_threshold');
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_weights', function (Blueprint $table) {
            $table->dropColumn('threshold_highly_recommended');
        });

        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn('default_threshold_highly_recommended');
        });
    }
};
