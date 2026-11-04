<?php

namespace App\Services\Configuracion;

use App\Models\CandidatoExterno;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data retention of external candidates (Peruvian Law 29733 on personal data):
 * candidates never hired whose requirements were all closed more than N days ago
 * can be removed together with their CV files.
 */
class RetencionDatos
{
    public const CLAVE_DIAS = 'retencion.dias';

    public const DIAS_POR_DEFECTO = 180;

    public const DIAS_MINIMO = 30;

    public const DIAS_MAXIMO = 3650;

    public function __construct(private readonly Ajustes $ajustes) {}

    public function dias(): int
    {
        return (int) $this->ajustes->obtener(self::CLAVE_DIAS, self::DIAS_POR_DEFECTO);
    }

    /**
     * Candidates that are not employees and only applied to requirements completed before the cut-off date.
     */
    public function elegibles(?int $dias = null): Builder
    {
        $corte = now()->subDays($dias ?? $this->dias());

        return CandidatoExterno::query()
            ->whereNull('fk_persona_contratada')
            // No application that is hired or belongs to a requirement still open or closed recently.
            ->whereDoesntHave('postulaciones', fn (Builder $postulacion) => $postulacion->where(
                fn (Builder $bloqueante) => $bloqueante
                    ->whereIn('estado', [Postulacion::ESTADO_CONTRATADO, Postulacion::ESTADO_LIBERADO])
                    ->orWhereHas('requerimiento', fn (Builder $requerimiento) => $requerimiento->where(
                        // Closed = complete or finalized; the cut-off counts from when it closed.
                        fn (Builder $abierto) => $abierto
                            ->whereNotIn('estado', ['completo', Requerimiento::ESTADO_FINALIZADO])
                            ->orWhereRaw('COALESCE(finalizado_at, completado_at) IS NULL')
                            ->orWhereRaw('COALESCE(finalizado_at, completado_at) > ?', [$corte])
                    ))
            ));
    }

    /**
     * Preview of what a purge would remove.
     *
     * @return array{candidatos: int, postulaciones: int, archivos: int, requerimientos: Collection<int, string>}
     */
    public function resumen(?int $dias = null): array
    {
        $ids = $this->elegibles($dias)->pluck('id');
        $postulaciones = Postulacion::query()->whereIn('fk_candidato', $ids);

        return [
            'candidatos' => $ids->count(),
            'postulaciones' => (clone $postulaciones)->count(),
            'archivos' => count($this->archivos($ids->all())),
            'requerimientos' => Requerimiento::query()
                ->whereIn('id', (clone $postulaciones)->select('fk_requerimiento'))
                ->orderByDesc('completado_at')
                ->pluck('titulo'),
        ];
    }

    /**
     * Remove the eligible candidates, their applications and their CV files.
     *
     * @return array{candidatos: int, postulaciones: int, archivos: int}
     */
    public function depurar(?int $dias = null): array
    {
        [$ids, $postulaciones, $archivos] = DB::transaction(function () use ($dias): array {
            $ids = $this->elegibles($dias)->lockForUpdate()->pluck('id')->all();
            $archivos = $this->archivos($ids);

            $postulaciones = Postulacion::query()->whereIn('fk_candidato', $ids)->delete();
            CandidatoExterno::query()->whereIn('id', $ids)->delete();

            return [$ids, $postulaciones, $archivos];
        });

        // Files are removed only after the records were deleted successfully.
        foreach ($archivos as $ruta) {
            Storage::disk('local')->delete($ruta);
            Storage::disk('public')->delete($ruta);
        }

        return ['candidatos' => count($ids), 'postulaciones' => $postulaciones, 'archivos' => count($archivos)];
    }

    /**
     * Distinct CV paths of the candidates (their latest CV and the ones sent in each application).
     *
     * @param  list<int>  $ids
     * @return list<string>
     */
    private function archivos(array $ids): array
    {
        return CandidatoExterno::query()->whereIn('id', $ids)->whereNotNull('cv_ruta')->pluck('cv_ruta')
            ->merge(Postulacion::query()->whereIn('fk_candidato', $ids)->whereNotNull('doc_solicitud')->pluck('doc_solicitud'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
