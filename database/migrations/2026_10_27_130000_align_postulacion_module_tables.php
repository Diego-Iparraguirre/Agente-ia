<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Align the recruitment tables with the postulaciones specification.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('postulacion', 'fec_postulacion')) {
            Schema::table('postulacion', function (Blueprint $table) {
                $table->date('fec_postulacion')->nullable()->after('doc_solicitud');
            });
        }

        // Normalize legacy states before restricting the enum values.
        DB::table('postulacion')->where('estado', 'descartado')->update(['estado' => 'inicial']);
        DB::table('postulacion')->where('estado', 'selecionado')->update(['estado' => 'evaluado']);

        Schema::table('postulacion', function (Blueprint $table) {
            $table->enum('estado', ['inicial', 'evaluado', 'contratado'])
                ->default('inicial')
                ->change();
        });

        if (! Schema::hasIndex('postulacion', 'postulacion_persona_requerimiento_unique')) {
            Schema::table('postulacion', function (Blueprint $table) {
                $table->unique(['fk_persona', 'fk_requerimiento'], 'postulacion_persona_requerimiento_unique');
            });
        }

        Schema::table('persona', function (Blueprint $table) {
            $table->string('nombres', 150)->nullable()->change();
            $table->string('apellidos', 150)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('postulacion', 'postulacion_persona_requerimiento_unique')) {
            if (! Schema::hasIndex('postulacion', 'postulacion_fk_persona_foreign')) {
                Schema::table('postulacion', function (Blueprint $table) {
                    $table->index('fk_persona', 'postulacion_fk_persona_foreign');
                });
            }

            Schema::table('postulacion', function (Blueprint $table) {
                $table->dropUnique('postulacion_persona_requerimiento_unique');
            });
        }

        Schema::table('postulacion', function (Blueprint $table) {
            $table->enum('estado', ['inicial', 'evaluado', 'descartado', 'selecionado'])->change();
        });

        if (Schema::hasColumn('postulacion', 'fec_postulacion')) {
            Schema::table('postulacion', function (Blueprint $table) {
                $table->dropColumn('fec_postulacion');
            });
        }
    }
};
