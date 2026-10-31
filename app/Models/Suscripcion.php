<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The subscription is global to the organization: the active one applies to
 * every user. `fk_user` records the administrator who contracted it.
 */
class Suscripcion extends Model
{
    protected $table = 'suscripcion';

    protected $fillable = [
        'fk_user',
        'fk_plan',
        'estado',
    ];

    protected $casts = [
        'estado' => 'boolean',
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
     * Active subscription of the organization (the latest active one), if any.
     */
    public static function vigente(): ?self
    {
        return self::query()->activas()->with('plan')->latest('id')->first();
    }
}
