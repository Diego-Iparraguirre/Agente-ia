<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track the background LinkedIn scans requested for each requirement.
     */
    public function up(): void
    {
        Schema::create('escaneo_linkedin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_requerimiento')->constrained('requerimiento')->cascadeOnDelete();
            $table->foreignId('fk_user')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('estado', ['en_cola', 'en_proceso', 'completado', 'fallido'])->default('en_cola');
            $table->unsignedTinyInteger('registrados')->default(0);
            $table->string('mensaje', 255)->nullable();
            $table->timestamp('iniciado_at')->nullable();
            $table->timestamp('finalizado_at')->nullable();
            $table->timestamps();

            $table->index(['fk_requerimiento', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('escaneo_linkedin');
    }
};
