<?php

namespace App\Services\Auditoria;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Writes audit entries. Logging never breaks the audited operation.
 */
class RegistroAuditoria
{
    public function registrar(string $accion, string $descripcion, ?Model $entidad = null, ?User $usuario = null): ?Auditoria
    {
        try {
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
            $usuario ??= auth()->user();

            return Auditoria::create([
                'fk_user' => $usuario?->getKey(),
                'accion' => mb_substr($accion, 0, 60),
                'descripcion' => mb_substr($descripcion, 0, 255),
                'entidad' => $entidad ? class_basename($entidad) : null,
                'entidad_id' => $entidad?->getKey(),
                'ip' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            ]);
        } catch (Throwable $excepcion) {
            report($excepcion);

            return null;
        }
    }
}
