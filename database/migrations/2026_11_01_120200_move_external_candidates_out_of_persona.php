<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Move the people that only exist as external candidates from `persona` to
     * `candidato_externo`. Hired external candidates are regularized: they get an
     * employee record (role "Colaborador") so history and closing acts stay consistent.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $personas = DB::table('persona')
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('empleado')->whereColumn('empleado.fk_persona', 'persona.id'))
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('postulacion')->whereColumn('postulacion.fk_persona', 'persona.id'))
                ->get();

            foreach ($personas as $persona) {
                $postulaciones = DB::table('postulacion')->where('fk_persona', $persona->id)->orderByDesc('id')->get();
                $contratada = $postulaciones->firstWhere('estado', 'contratado');
                $ahora = now();

                $candidatoId = DB::table('candidato_externo')->insertGetId([
                    'nombres' => $persona->nombres,
                    'apellidos' => $persona->apellidos,
                    'celular' => $persona->celular,
                    'correo' => $persona->correo,
                    'habilidades' => $persona->habilidades,
                    'enlace_linkedin' => $postulaciones->pluck('enlace_perfil')->filter()->first(),
                    'cv_ruta' => $postulaciones->pluck('doc_solicitud')->filter()->first(),
                    'fk_persona_contratada' => $contratada ? $persona->id : null,
                    'contratado_at' => $contratada ? ($contratada->updated_at ?? $ahora) : null,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);

                DB::table('postulacion')->where('fk_persona', $persona->id)->update(['fk_candidato' => $candidatoId]);

                if ($contratada) {
                    // Regularize: a hired external candidate is an employee.
                    DB::table('empleado')->insert([
                        'fk_persona' => $persona->id,
                        'fk_rol' => $this->rolColaborador(),
                        'fec_incorporacion' => substr((string) ($contratada->updated_at ?? $ahora), 0, 10),
                        'activo' => true,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ]);

                    continue;
                }

                DB::table('postulacion')->where('fk_persona', $persona->id)->update(['fk_persona' => null]);
                DB::table('persona')->where('id', $persona->id)->delete();
            }
        });
    }

    /**
     * Best effort: recreate a `persona` for every external application without one.
     * Employees created by the regularization are kept.
     */
    public function down(): void
    {
        DB::transaction(function (): void {
            $candidatos = DB::table('candidato_externo')
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('postulacion')
                    ->whereColumn('postulacion.fk_candidato', 'candidato_externo.id')
                    ->whereNull('postulacion.fk_persona'))
                ->get();

            foreach ($candidatos as $candidato) {
                $personaId = DB::table('persona')->insertGetId([
                    'nombres' => $candidato->nombres,
                    'apellidos' => $candidato->apellidos,
                    'celular' => $candidato->celular,
                    'correo' => $candidato->correo,
                    'habilidades' => $candidato->habilidades,
                ]);

                DB::table('postulacion')
                    ->where('fk_candidato', $candidato->id)
                    ->whereNull('fk_persona')
                    ->update(['fk_persona' => $personaId]);
            }

            DB::table('postulacion')->update(['fk_candidato' => null]);
        });
    }

    private function rolColaborador(): int
    {
        return (int) (DB::table('rol')->where('nombre_rol', 'Colaborador')->value('id')
            ?? DB::table('rol')->insertGetId(['nombre_rol' => 'Colaborador']));
    }
};
