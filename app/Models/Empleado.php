<?php

namespace App\Models;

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
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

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
