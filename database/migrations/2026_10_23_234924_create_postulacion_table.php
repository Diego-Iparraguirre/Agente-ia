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
        Schema::create('postulacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_persona')->constrained('persona');
            $table->foreignId('fk_requerimiento')->constrained('requerimiento');
            $table->foreignId('fk_origen')->constrained('origen_candidato');
            $table->string('enlace_perfil', 255)->nullable();
            $table->string('doc_solicitud', 255)->nullable();
            $table->enum('estado', ['inicial', 'evaluado', 'descartado', 'selecionado']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('postulacion');
    }
};
