<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

        Schema::create('knowledge_base_contents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('position_id');
            $table->string('category', 32);
            $table->string('title')->nullable();
            $table->text('content');
            $table->timestamps();

            $table->foreign('position_id')->references('id')->on('positions')->onDelete('cascade');

            $table->unique(['position_id', 'category']);
        });

        DB::statement("
            ALTER TABLE knowledge_base_contents
            ADD CONSTRAINT chk_kb_category
            CHECK (category IN ('job_description','competency','requirement','evaluation_criteria'))
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_base_contents');
    }
};
