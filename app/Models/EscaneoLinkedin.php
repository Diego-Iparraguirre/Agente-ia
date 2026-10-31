<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EscaneoLinkedin extends Model
{
    public const EN_COLA = 'en_cola';

    public const EN_PROCESO = 'en_proceso';

    public const COMPLETADO = 'completado';

    public const FALLIDO = 'fallido';

    public const CANCELADO = 'cancelado';

    /**
     * Minutes after which an unfinished scan is considered abandoned
     * (for example, when no queue worker picked it up).
     */
    public const MINUTOS_EXPIRACION = 10;

    protected $table = 'escaneo_linkedin';

    protected $attributes = [
        'estado' => self::EN_COLA,
        'registrados' => 0,
    ];

    protected $fillable = [
        'fk_requerimiento',
        'fk_user',
        'estado',
        'registrados',
        'mensaje',
        'iniciado_at',
        'finalizado_at',
    ];

    protected $casts = [
        'registrados' => 'integer',
        'iniciado_at' => 'datetime',
        'finalizado_at' => 'datetime',
    ];

    public function requerimiento(): BelongsTo
    {
        return $this->belongsTo(Requerimiento::class, 'fk_requerimiento');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user');
    }

    /**
     * Scans that are queued or running and have not expired.
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query
            ->whereIn('estado', [self::EN_COLA, self::EN_PROCESO])
            ->where('updated_at', '>=', now()->subMinutes(self::MINUTOS_EXPIRACION));
    }

    public function estaActivo(): bool
    {
        return $this->estaPendiente()
            && $this->updated_at?->greaterThanOrEqualTo(now()->subMinutes(self::MINUTOS_EXPIRACION)) === true;
    }

    public function estaCompletado(): bool
    {
        return $this->estado === self::COMPLETADO;
    }

    public function estaFallido(): bool
    {
        return $this->estado === self::FALLIDO;
    }

    public function estaCancelado(): bool
    {
        return $this->estado === self::CANCELADO;
    }

    /**
     * Whether the scan is still queued or running, regardless of expiration.
     */
    public function estaPendiente(): bool
    {
        return in_array($this->estado, [self::EN_COLA, self::EN_PROCESO], true);
    }

    /**
     * Mark the scan as finished with the given state and message.
     */
    public function finalizar(string $estado, string $mensaje, int $registrados = 0): void
    {
        // A cancellation made by the user is final and is never overwritten by the job.
        if ($estado !== self::CANCELADO && $this->newQuery()->whereKey($this->getKey())->where('estado', self::CANCELADO)->exists()) {
            $this->refresh();

            return;
        }

        $this->forceFill([
            'estado' => $estado,
            'mensaje' => mb_substr($mensaje, 0, 255),
            'registrados' => $registrados,
            'finalizado_at' => now(),
        ])->save();
    }

    /**
     * Payload consumed by the pipeline view to render the scan status.
     *
     * @return array<string, mixed>
     */
    public function aEstado(): array
    {
        return [
            'id' => $this->getKey(),
            'estado' => $this->estado,
            'activo' => $this->estaActivo(),
            'registrados' => $this->registrados,
            'mensaje' => $this->mensaje,
            'iniciado' => $this->created_at?->toIso8601String(),
        ];
    }
}
