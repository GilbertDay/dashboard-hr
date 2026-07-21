<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->enum('type', ['fulltime', 'parttime', 'intern'])->default('fulltime')->after('slug');
            $table->bigInteger('salary')->nullable()->after('skills');
            $table->text('benefits')->nullable()->after('salary');
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn(['type', 'salary', 'benefits']);
        });
    }
};
