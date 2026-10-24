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
        Schema::create('requerimiento', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 255);
            $table->date('fecha_limite')->nullable();
            $table->string('ruta_documento', 255)->nullable();
            $table->foreignId('fk_empleado')->constrained('empleado');
            $table->json('detalles')->nullable();
            $table->enum('estado', ['pendiente', 'firmado', 'completo'])->default('pendiente');
            $table->integer('cantidad_vacantes');
            $table->foreignId('fk_departamento')->constrained('departamento');
            $table->foreignId('fk_modalidad')->constrained('modalidad');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('requerimiento');
    }
};
