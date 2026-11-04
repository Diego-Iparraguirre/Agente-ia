<?php

namespace App\Services\Contratacion;

use App\Models\Empleado;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Ends a hire (end of contract, no renewal, resignation, ...). The application is
 * kept as history with state "liberado"; signed closing acts are never modified.
 */
class LiberacionContratos
{
    /**
     * Release reasons meaning the position itself ended (no replacement needed): releasing the
     * last active hire of a complete requirement for one of them finalizes the requirement.
     */
    public const MOTIVOS_FIN_DEL_PUESTO = ['requerimiento_finalizado', 'fin_contrato', 'no_renovacion'];

    /**
     * Release reasons that usually need a replacement: "reopen the vacancy" is suggested.
     */
    public const MOTIVOS_CON_REEMPLAZO = ['renuncia', 'despido'];

    /**
     * @param  array{motivo: string, fecha: string, observacion?: ?string, reabrir_vacante?: bool, deshabilitar_empleado?: bool}  $datos
     * @return array{vacante_reabierta: bool, requerimiento_finalizado: bool, empleado_deshabilitado: bool}
     */
    public function liberar(Postulacion $postulacion, array $datos): array
    {
        return DB::transaction(function () use ($postulacion, $datos): array {
            $requerimiento = Requerimiento::query()->lockForUpdate()->findOrFail($postulacion->fk_requerimiento);
            $postulacion = Postulacion::query()->lockForUpdate()->findOrFail($postulacion->getKey());

            if (! $postulacion->estaContratada()) {
                throw new RuntimeException('Solo se pueden liberar contrataciones activas.');
            }

            $this->marcarLiberada($postulacion, $datos['motivo'], $datos['fecha'], $datos['observacion'] ?? null);

            $reabrir = ($datos['reabrir_vacante'] ?? false) === true && $datos['motivo'] !== 'requerimiento_finalizado';
            $vacanteReabierta = false;
            $finalizado = false;

            if ($reabrir && $requerimiento->estaCompleto()) {
                $requerimiento->update(['estado' => 'firmado', 'completado_at' => null]);
                $vacanteReabierta = true;
            } elseif (! $reabrir && $this->correspondeFinalizar($requerimiento, $datos['motivo'])) {
                $requerimiento->update(['estado' => Requerimiento::ESTADO_FINALIZADO, 'finalizado_at' => now()]);
                $finalizado = true;
            }

            $empleadoDeshabilitado = false;

            if (($datos['deshabilitar_empleado'] ?? false) === true && $postulacion->fk_persona) {
                $empleadoDeshabilitado = Empleado::query()
                    ->where('fk_persona', $postulacion->fk_persona)
                    ->where('activo', true)
                    ->update(['activo' => false]) > 0;
            }

            return [
                'vacante_reabierta' => $vacanteReabierta,
                'requerimiento_finalizado' => $finalizado,
                'empleado_deshabilitado' => $empleadoDeshabilitado,
            ];
        });
    }

    /**
     * Finalize a signed or complete requirement by hand, optionally releasing its active hires
     * with the reason "requerimiento finalizado".
     *
     * @return int Number of hires released.
     */
    public function finalizarRequerimiento(Requerimiento $requerimiento, bool $liberarContratados): int
    {
        return DB::transaction(function () use ($requerimiento, $liberarContratados): int {
            $requerimiento = Requerimiento::query()->lockForUpdate()->findOrFail($requerimiento->getKey());

            if (! $requerimiento->puedeFinalizarse()) {
                throw new RuntimeException('Solo se pueden finalizar requerimientos firmados o completos.');
            }

            $liberados = 0;

            if ($liberarContratados) {
                $activos = Postulacion::query()
                    ->where('fk_requerimiento', $requerimiento->getKey())
                    ->where('estado', Postulacion::ESTADO_CONTRATADO)
                    ->lockForUpdate()
                    ->get();

                foreach ($activos as $postulacion) {
                    $this->marcarLiberada($postulacion, 'requerimiento_finalizado', today()->toDateString(), null);
                    $liberados++;
                }
            }

            $requerimiento->update(['estado' => Requerimiento::ESTADO_FINALIZADO, 'finalizado_at' => now()]);

            return $liberados;
        });
    }

    private function marcarLiberada(Postulacion $postulacion, string $motivo, string $fecha, ?string $observacion): void
    {
        $postulacion->update([
            'estado' => Postulacion::ESTADO_LIBERADO,
            'liberado_at' => Carbon::parse($fecha)->toDateString(),
            'motivo_liberacion' => $motivo,
            'observacion_liberacion' => $observacion,
        ]);
    }

    /**
     * The requirement ends when its position ended and nobody remains hired:
     * always for "requerimiento finalizado", and for end of contract / no renewal
     * only if it was already complete (a signed one is still recruiting).
     */
    private function correspondeFinalizar(Requerimiento $requerimiento, string $motivo): bool
    {
        if (! in_array($motivo, self::MOTIVOS_FIN_DEL_PUESTO, true) || ! $requerimiento->puedeFinalizarse()) {
            return false;
        }

        if ($motivo !== 'requerimiento_finalizado' && ! $requerimiento->estaCompleto()) {
            return false;
        }

        return ! Postulacion::query()
            ->where('fk_requerimiento', $requerimiento->getKey())
            ->where('estado', Postulacion::ESTADO_CONTRATADO)
            ->exists();
    }
}
