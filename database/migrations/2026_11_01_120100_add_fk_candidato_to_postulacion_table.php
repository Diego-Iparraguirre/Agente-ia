<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Internal applications point to `persona`; external ones point to `candidato_externo`
     * (and also to `persona` once the candidate is hired).
     */
    public function up(): void
    {
        Schema::table('postulacion', function (Blueprint $table) {
            $table->foreignId('fk_candidato')->nullable()->after('fk_persona')
                ->constrained('candidato_externo')->restrictOnDelete();
            $table->unique(['fk_candidato', 'fk_requerimiento'], 'postulacion_candidato_requerimiento_unique');
        });

        Schema::table('postulacion', function (Blueprint $table) {
            $table->unsignedBigInteger('fk_persona')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('postulacion', function (Blueprint $table) {
            $table->dropUnique('postulacion_candidato_requerimiento_unique');
            $table->dropConstrainedForeignId('fk_candidato');
        });

        Schema::table('postulacion', function (Blueprint $table) {
            $table->unsignedBigInteger('fk_persona')->nullable(false)->change();
        });
    }
};
