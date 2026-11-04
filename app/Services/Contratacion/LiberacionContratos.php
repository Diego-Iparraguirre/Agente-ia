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
     * @param  array{motivo: string, fecha: string, observacion?: ?string, reabrir_vacante?: bool, deshabilitar_empleado?: bool}  $datos
     * @return array{vacante_reabierta: bool, empleado_deshabilitado: bool}
     */
    public function liberar(Postulacion $postulacion, array $datos): array
    {
        return DB::transaction(function () use ($postulacion, $datos): array {
            $postulacion = Postulacion::query()->lockForUpdate()->findOrFail($postulacion->getKey());

            if (! $postulacion->estaContratada()) {
                throw new RuntimeException('Solo se pueden liberar contrataciones activas.');
            }

            $postulacion->update([
                'estado' => Postulacion::ESTADO_LIBERADO,
                'liberado_at' => Carbon::parse($datos['fecha'])->toDateString(),
                'motivo_liberacion' => $datos['motivo'],
                'observacion_liberacion' => $datos['observacion'] ?? null,
            ]);

            $vacanteReabierta = false;

            if (($datos['reabrir_vacante'] ?? false) === true) {
                $requerimiento = Requerimiento::query()->lockForUpdate()->findOrFail($postulacion->fk_requerimiento);

                if ($requerimiento->estado === 'completo') {
                    $requerimiento->update(['estado' => 'firmado', 'completado_at' => null]);
                    $vacanteReabierta = true;
                }
            }

            $empleadoDeshabilitado = false;

            if (($datos['deshabilitar_empleado'] ?? false) === true && $postulacion->fk_persona) {
                $empleadoDeshabilitado = Empleado::query()
                    ->where('fk_persona', $postulacion->fk_persona)
                    ->where('activo', true)
                    ->update(['activo' => false]) > 0;
            }

            return ['vacante_reabierta' => $vacanteReabierta, 'empleado_deshabilitado' => $empleadoDeshabilitado];
        });
    }
}
