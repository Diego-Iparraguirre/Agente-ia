<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requerimiento extends Model
{
    protected $table = 'requerimiento';

    protected $fillable = [
        'titulo',
        'fecha_limite',
        'ruta_documento',
        'fk_empleado',
        'detalles',
        'estado',
        'cantidad_vacantes',
        'fk_departamento',
        'fk_modalidad',
    ];

    protected $casts = [
        'fecha_limite' => 'date',
        'detalles' => 'array',
        'cantidad_vacantes' => 'integer',
    ];

    public $timestamps = false;

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'fk_empleado');
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class, 'fk_departamento');
    }

    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(Modalidad::class, 'fk_modalidad');
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'fk_requerimiento');
    }

    public function firmas(): HasMany
    {
        return $this->hasMany(FirmaRequerimiento::class, 'fk_requerimiento');
    }

    /**
     * Determine whether the requirement has been signed or left the draft state.
     */
    public function estaFirmado(): bool
    {
        if ($this->estado !== 'pendiente') {
            return true;
        }

        return $this->relationLoaded('firmas')
            ? $this->firmas->isNotEmpty()
            : $this->firmas()->exists();
    }
}
