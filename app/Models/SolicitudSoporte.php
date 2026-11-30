<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudSoporte extends Model
{
    use HasFactory;

    public const PENDIENTE = 'pendiente';

    public const ATENDIDO = 'atendido';

    public const TIPO_RECLAMO = 'reclamo';

    public const TIPO_SOPORTE = 'soporte_tecnico';

    public const TIPO_CONSULTA = 'consulta';

    /**
     * @var array<string, string>
     */
    public const TIPOS = [
        self::TIPO_RECLAMO => 'Reclamo',
        self::TIPO_SOPORTE => 'Soporte técnico',
        self::TIPO_CONSULTA => 'Consulta',
    ];

    protected $table = 'solicitud_soporte';

    protected $fillable = [
        'fk_user',
        'tipo',
        'asunto',
        'mensaje',
        'estado',
        'atendido_at',
    ];

    protected $attributes = [
        'estado' => self::PENDIENTE,
    ];

    protected function casts(): array
    {
        return [
            'atendido_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user');
    }

    public function estaAtendido(): bool
    {
        return $this->estado === self::ATENDIDO;
    }

    public function marcarAtendido(): void
    {
        $this->forceFill([
            'estado' => self::ATENDIDO,
            'atendido_at' => now(),
        ])->save();
    }

    /**
     * @param  Builder<SolicitudSoporte>  $query
     * @return Builder<SolicitudSoporte>
     */
    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', self::PENDIENTE);
    }

    public function tipoEtiqueta(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }
}
