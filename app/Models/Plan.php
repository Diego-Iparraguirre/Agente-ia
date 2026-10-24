<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $table = 'plan';

    protected $fillable = [
        'nombre_plan',
        'precio',
        'permite_agentes',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'permite_agentes' => 'boolean',
    ];

    public $timestamps = false;

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class, 'fk_plan');
    }
}
