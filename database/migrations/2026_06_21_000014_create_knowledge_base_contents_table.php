<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_base_contents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('position_id');
            $table->string('category', 50);
            $table->string('title', 255);
            $table->text('content');
            $table->string('sync_status', 20)->default('pending');
            $table->integer('chunk_count')->nullable();
            $table->json('qdrant_point_ids')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->foreign('position_id')->references('id')->on('positions')->onDelete('cascade');
            $table->index('category');
            $table->index('sync_status');
            $table->index('position_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_base_contents');
    }
};
