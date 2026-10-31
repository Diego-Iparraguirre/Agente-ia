<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * External candidates (CV / LinkedIn) live outside `persona` until they are hired.
     */
    public function up(): void
    {
        Schema::create('candidato_externo', function (Blueprint $table) {
            $table->id();
            $table->string('nombres', 150)->nullable();
            $table->string('apellidos', 150)->nullable();
            $table->string('celular', 20)->nullable();
            $table->string('correo', 100)->nullable()->index();
            $table->json('habilidades')->nullable();
            $table->string('enlace_linkedin', 255)->nullable()->index();
            $table->string('cv_ruta', 255)->nullable();
            // Set only when the candidate is hired and becomes an employee.
            $table->foreignId('fk_persona_contratada')->nullable()->constrained('persona')->nullOnDelete();
            $table->timestamp('contratado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidato_externo');
    }
};
