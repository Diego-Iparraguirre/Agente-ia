<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
