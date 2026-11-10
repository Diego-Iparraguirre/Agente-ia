<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paid plan of the organization. Two tiers are offered, each billed monthly or yearly:
 * Básico (whole recruitment flow, no AI agents) and Superior (adds the AI agents).
 */
class Plan extends Model
{
    public const BASICO_MENSUAL = 'Básico Mensual';

    public const BASICO_ANUAL = 'Básico Anual';

    public const SUPERIOR_MENSUAL = 'Superior Mensual';

    public const SUPERIOR_ANUAL = 'Superior Anual';

    public const NIVEL_BASICO = 'Básico';

    public const NIVEL_SUPERIOR = 'Superior';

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

    /**
     * Higher tier: unlocks the AI agents.
     */
    public function esSuperior(): bool
    {
        return $this->permiteAgentes();
    }

    public function permiteAgentes(): bool
    {
        return $this->permite_agentes === true;
    }

    /**
     * Tier name ("Básico" or "Superior"), regardless of the billing period.
     */
    public function nivel(): string
    {
        return $this->esSuperior() ? self::NIVEL_SUPERIOR : self::NIVEL_BASICO;
    }

    /**
     * Whether the plan has a billing period and expires.
     */
    public function esRecurrente(): bool
    {
        return $this->duracion_dias !== null && $this->duracion_dias > 0;
    }

    /**
     * Whether the plan is billed yearly.
     */
    public function esAnual(): bool
    {
        return $this->esRecurrente() && $this->duracion_dias >= 365;
    }

    /**
     * Billing period shown next to the price.
     */
    public function periodoEtiqueta(): string
    {
        return match (true) {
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

    /**
     * Plan names grouped by tier, with their monthly and annual variants.
     *
     * @return array<string, array{mensual: string, anual: string}>
     */
    public static function niveles(): array
    {
        return [
            self::NIVEL_BASICO => ['mensual' => self::BASICO_MENSUAL, 'anual' => self::BASICO_ANUAL],
            self::NIVEL_SUPERIOR => ['mensual' => self::SUPERIOR_MENSUAL, 'anual' => self::SUPERIOR_ANUAL],
        ];
    }
}
