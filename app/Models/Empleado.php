<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empleado extends Model
{
    protected $table = 'empleado';

    protected $attributes = [
        'activo' => true,
    ];

    protected $fillable = [
        'fk_persona',
        'fk_rol',
        'fec_incorporacion',
        'activo',
    ];

    protected $casts = [
        'fec_incorporacion' => 'date',
        'activo' => 'boolean',
    ];

    /**
     * Assign the incorporation date automatically when it is not provided.
     */
    protected static function booted(): void
    {
        static::creating(function (Empleado $empleado): void {
            $empleado->fec_incorporacion ??= now()->toDateString();
        });
    }

    /**
     * Active employees with the recruiter role, eligible to own a requirement.
     */
    public function scopeReclutadores(Builder $query): Builder
    {
        return $query->where('fk_rol', Rol::RECLUTADOR)->where('activo', true);
    }

    /**
     * Active employees whose mandatory data is missing (typically recently hired
     * external candidates). Evaluated in PHP: the JSON skills rule is not portable in SQL.
     *
     * @return list<int>
     */
    public static function idsActivosIncompletos(): array
    {
        return self::query()
            ->with('persona')
            ->where('activo', true)
            ->get()
            ->filter(fn (self $empleado): bool => $empleado->persona === null || ! $empleado->persona->estaCompleta())
            ->map(fn (self $empleado): int => (int) $empleado->getKey())
            ->values()
            ->all();
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'fk_persona');
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'fk_rol');
    }

    public function requerimientos(): HasMany
    {
        return $this->hasMany(Requerimiento::class, 'fk_empleado');
    }
}
