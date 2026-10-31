<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The subscription is global to the organization: the active one applies to
 * every user. `fk_user` records the administrator who contracted it.
 * Paid plans expire at `vence_at`; once expired the organization is on the Free plan.
 */
class Suscripcion extends Model
{
    /**
     * Days before expiration when the "about to expire" warning is shown.
     */
    public const DIAS_AVISO_VENCIMIENTO = 5;

    protected $table = 'suscripcion';

    protected $fillable = [
        'fk_user',
        'fk_plan',
        'estado',
        'vence_at',
    ];

    protected $casts = [
        'estado' => 'boolean',
        'vence_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'fk_plan');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'fk_suscripcion');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('estado', true);
    }

    /**
     * Active subscriptions that have not expired.
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->activas()->where(fn (Builder $q) => $q
            ->whereNull('vence_at')
            ->orWhere('vence_at', '>', now()));
    }

    /**
     * Current subscription of the organization (the latest valid one), if any.
     */
    public static function vigente(): ?self
    {
        return self::query()->vigentes()->with('plan')->latest('id')->first();
    }

    /**
     * Latest subscription that is still marked active but already expired.
     */
    public static function ultimaVencida(): ?self
    {
        return self::query()
            ->activas()
            ->whereNotNull('vence_at')
            ->where('vence_at', '<=', now())
            ->with('plan')
            ->latest('id')
            ->first();
    }

    public function estaVencida(): bool
    {
        return $this->vence_at !== null && $this->vence_at->lessThanOrEqualTo(now());
    }

    /**
     * Whole days left until expiration (null when it never expires).
     */
    public function diasRestantes(): ?int
    {
        if ($this->vence_at === null) {
            return null;
        }

        return max(0, (int) ceil(now()->diffInSeconds($this->vence_at, false) / 86400));
    }

    public function estaPorVencer(): bool
    {
        $dias = $this->diasRestantes();

        return $dias !== null && ! $this->estaVencida() && $dias <= self::DIAS_AVISO_VENCIMIENTO;
    }
}
