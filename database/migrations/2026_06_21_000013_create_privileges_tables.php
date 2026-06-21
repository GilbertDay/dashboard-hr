<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('privileges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 60)->unique();     // e.g. 'knowledge-base', 'posisi', 'pengguna'
            $table->string('label', 100);             // e.g. 'Knowledge Base', 'Posisi & Bobot'
            $table->string('group', 60)->default('general'); // e.g. 'konfigurasi', 'operasional'
            $table->text('description')->nullable();
        });

        Schema::create('role_privileges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('role', 30);       // 'admin' | 'hr_staff'
            $table->uuid('privilege_id');

            $table->foreign('privilege_id')->references('id')->on('privileges')->onDelete('cascade');
            $table->unique(['role', 'privilege_id']);
            $table->index('role');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_privileges');
        Schema::dropIfExists('privileges');
    }
};
