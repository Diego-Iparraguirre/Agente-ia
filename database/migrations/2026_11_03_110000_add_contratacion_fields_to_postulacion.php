<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hiring lifecycle: hire date, optional contract end, and release
     * (end of contract, resignation, etc.) without losing the history.
     */
    public function up(): void
    {
        Schema::table('postulacion', function (Blueprint $table) {
            $table->timestamp('contratado_at')->nullable()->after('estado');
            $table->date('fin_contrato')->nullable()->after('contratado_at');
            $table->date('liberado_at')->nullable()->after('fin_contrato');
            $table->string('motivo_liberacion', 40)->nullable()->after('liberado_at');
            $table->string('observacion_liberacion', 255)->nullable()->after('motivo_liberacion');
        });

        Schema::table('postulacion', function (Blueprint $table) {
            $table->enum('estado', ['inicial', 'evaluado', 'contratado', 'liberado'])->default('inicial')->change();
        });

        // Existing hires: their last update is the hiring moment.
        DB::table('postulacion')
            ->where('estado', 'contratado')
            ->whereNull('contratado_at')
            ->update(['contratado_at' => DB::raw('updated_at')]);

        // Closing acts keep a copy of who was hired when they were issued.
        Schema::table('acta_contratacion', function (Blueprint $table) {
            $table->json('contratados')->nullable()->after('ip_origen');
        });

        foreach (DB::table('acta_contratacion')->whereNull('contratados')->get() as $acta) {
            $copia = DB::table('postulacion')
                ->leftJoin('persona', 'persona.id', '=', 'postulacion.fk_persona')
                ->leftJoin('candidato_externo', 'candidato_externo.id', '=', 'postulacion.fk_candidato')
                ->leftJoin('origen_candidato', 'origen_candidato.id', '=', 'postulacion.fk_origen')
                ->where('postulacion.fk_requerimiento', $acta->fk_requerimiento)
                ->where('postulacion.estado', 'contratado')
                ->orderBy('postulacion.id')
                ->get([
                    'postulacion.id',
                    DB::raw('COALESCE(persona.nombres, candidato_externo.nombres) as nombres'),
                    DB::raw('COALESCE(persona.apellidos, candidato_externo.apellidos) as apellidos'),
                    DB::raw('COALESCE(persona.correo, candidato_externo.correo) as correo'),
                    DB::raw('COALESCE(persona.celular, candidato_externo.celular) as celular'),
                    'origen_candidato.nombre_origen as origen',
                ])
                ->map(fn (object $fila): array => [
                    'postulacion_id' => $fila->id,
                    'nombre' => trim(($fila->nombres ?? '').' '.($fila->apellidos ?? '')) ?: 'Candidato sin nombre',
                    'correo' => $fila->correo,
                    'celular' => $fila->celular,
                    'origen' => $fila->origen,
                ])
                ->all();

            DB::table('acta_contratacion')->where('id', $acta->id)->update(['contratados' => json_encode($copia, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        Schema::table('acta_contratacion', function (Blueprint $table) {
            $table->dropColumn('contratados');
        });

        DB::table('postulacion')->where('estado', 'liberado')->update(['estado' => 'contratado']);

        Schema::table('postulacion', function (Blueprint $table) {
            $table->enum('estado', ['inicial', 'evaluado', 'contratado'])->default('inicial')->change();
            $table->dropColumn(['contratado_at', 'fin_contrato', 'liberado_at', 'motivo_liberacion', 'observacion_liberacion']);
        });
    }
};
