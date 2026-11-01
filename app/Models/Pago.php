<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Simulated payment (academic prototype): no real money is processed and
 * no card number or CVV is ever stored, only a masked `referencia`.
 */
class Pago extends Model
{
    public const METODO_YAPE = 'yape';

    public const METODO_PLIN = 'plin';

    public const METODO_TARJETA = 'tarjeta';

    public const METODOS = [self::METODO_YAPE, self::METODO_PLIN, self::METODO_TARJETA];

    protected $table = 'pago';

    protected $fillable = [
        'fk_suscripcion',
        'monto',
        'metodo',
        'telefono_yape',
        'transaccion_id',
        'referencia',
        'estado',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'estado' => 'boolean',
    ];

    public function comprobante(): HasOne
    {
        return $this->hasOne(Comprobante::class, 'fk_pago');
    }

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(Suscripcion::class, 'fk_suscripcion');
    }

    /**
     * Human readable payment method.
     */
    public function metodoEtiqueta(): string
    {
        return match ($this->metodo) {
            self::METODO_YAPE => 'Yape',
            self::METODO_PLIN => 'Plin',
            self::METODO_TARJETA => 'Tarjeta',
            default => ucfirst((string) $this->metodo),
        };
    }
}
