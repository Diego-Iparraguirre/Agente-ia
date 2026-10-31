<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    public const GRATUITO = 'Gratuito';

    public const PREMIUM = 'Premium';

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

    public function scopePorNombre(Builder $query, string $nombre): Builder
    {
        return $query->where('nombre_plan', $nombre);
    }

    public function esGratuito(): bool
    {
        return $this->nombre_plan === self::GRATUITO || (float) $this->precio <= 0;
    }

    public function esPremium(): bool
    {
        return $this->nombre_plan === self::PREMIUM;
    }

    public function permiteAgentes(): bool
    {
        return $this->permite_agentes === true;
    }

    /**
     * Price formatted in Peruvian soles.
     */
    public function precioFormateado(): string
    {
        return 'S/ '.number_format((float) $this->precio, 2);
    }
}
