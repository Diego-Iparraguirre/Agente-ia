<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    public const GRATUITO = 'Gratuito';

    public const PREMIUM_MENSUAL = 'Premium Mensual';

    public const PREMIUM_ANUAL = 'Premium Anual';

    protected $table = 'plan';

    protected $fillable = [
        'nombre_plan',
        'precio',
        'permite_agentes',
        'duracion_dias',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'permite_agentes' => 'boolean',
        'duracion_dias' => 'integer',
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

    /**
     * Paid plan that unlocks the AI agents.
     */
    public function esPremium(): bool
    {
        return $this->permiteAgentes() && ! $this->esGratuito();
    }

    public function permiteAgentes(): bool
    {
        return $this->permite_agentes === true;
    }

    /**
     * Whether the plan has a billing period and expires.
     */
    public function esRecurrente(): bool
    {
        return $this->duracion_dias !== null && $this->duracion_dias > 0;
    }

    /**
     * Billing period shown next to the price.
     */
    public function periodoEtiqueta(): string
    {
        return match (true) {
            $this->esGratuito() => 'sin costo',
            ! $this->esRecurrente() => 'pago único',
            $this->duracion_dias >= 365 => 'por año',
            $this->duracion_dias >= 28 && $this->duracion_dias <= 31 => 'por mes',
            default => 'cada '.$this->duracion_dias.' días',
        };
    }

    /**
     * Short name of the billing period ("Mensual", "Anual").
     */
    public function modalidad(): string
    {
        return match ($this->periodoEtiqueta()) {
            'por mes' => 'Mensual',
            'por año' => 'Anual',
            'sin costo' => 'Gratuito',
            'pago único' => 'Pago único',
            default => 'Cada '.$this->duracion_dias.' días',
        };
    }

    /**
     * Savings percentage of this plan against paying a monthly plan for the same time.
     */
    public function ahorroFrente(Plan $mensual): ?int
    {
        if (! $this->esRecurrente() || ! $mensual->esRecurrente() || (float) $mensual->precio <= 0) {
            return null;
        }

        // Compare against whole monthly payments (an annual plan equals 12 monthly payments).
        $periodos = (int) round($this->duracion_dias / $mensual->duracion_dias);

        if ($periodos <= 1) {
            return null;
        }

        $equivalente = (float) $mensual->precio * $periodos;

        if ($equivalente <= (float) $this->precio) {
            return null;
        }

        return (int) round((1 - (float) $this->precio / $equivalente) * 100);
    }

    /**
     * Price formatted in Peruvian soles.
     */
    public function precioFormateado(): string
    {
        return 'S/ '.number_format((float) $this->precio, 2);
    }
}
