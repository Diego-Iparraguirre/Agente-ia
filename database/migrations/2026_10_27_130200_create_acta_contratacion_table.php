<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store the closing act generated for a completed requirement.
     */
    public function up(): void
    {
        Schema::create('acta_contratacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_requerimiento')->constrained('requerimiento');
            $table->foreignId('fk_user')->constrained('users');
            $table->string('hash', 64)->unique();
            $table->string('hash_archivo', 64)->nullable();
            $table->string('ruta_documento', 255)->nullable();
            $table->string('ip_origen', 45)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('acta_contratacion');
    }
};
