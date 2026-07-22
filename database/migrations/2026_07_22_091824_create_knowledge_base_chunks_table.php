<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_base_chunks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('content_id');
            $table->uuid('position_id');
            $table->string('category', 50);
            $table->smallInteger('chunk_index');
            $table->text('chunk_text');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('content_id')->references('id')->on('knowledge_base_contents')->onDelete('cascade');
            $table->foreign('position_id')->references('id')->on('positions')->onDelete('cascade');

            $table->index(['position_id', 'category']);
            $table->unique(['content_id', 'chunk_index']);
        });

        DB::statement('ALTER TABLE knowledge_base_chunks ADD COLUMN embedding vector(768) NOT NULL');

        DB::statement('CREATE INDEX idx_kb_chunks_embedding ON knowledge_base_chunks USING hnsw (embedding vector_cosine_ops)');
    }


    public function down(): void
    {
        Schema::dropIfExists('knowledge_base_chunks');
    }
};
