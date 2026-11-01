<?php

use App\Models\Auditoria;
use App\Models\User;
use App\Services\Auditoria\RegistroAuditoria;
use Illuminate\Database\Eloquent\Model;

if (! function_exists('auditar')) {
    /**
     * Record an audit entry: auditar('requerimiento.firmado', 'Firmó el requerimiento REQ-00001', $requerimiento).
     */
    function auditar(string $accion, string $descripcion, ?Model $entidad = null, ?User $usuario = null): ?Auditoria
    {
        return app(RegistroAuditoria::class)->registrar($accion, $descripcion, $entidad, $usuario);
    }
}
