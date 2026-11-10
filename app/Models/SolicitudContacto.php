<?php

namespace App\Models;

use App\Support\Telefono;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Contact request sent by a prospective customer from the landing page.
 */
class SolicitudContacto extends Model
{
    protected $table = 'solicitud_contacto';

    protected $fillable = [
        'nombres',
        'empresa',
        'correo',
        'celular',
        'fk_plan',
        'mensaje',
        'ip',
    ];

    protected $casts = [
        'atendido' => 'boolean',
        'atendido_at' => 'datetime',
    ];

    protected $attributes = [
        'atendido' => false,
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'fk_plan');
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('atendido', false);
    }

    /**
     * Mobile numbers are always stored as 9 digits.
     */
    protected function celular(): Attribute
    {
        return Attribute::make(set: fn (?string $valor): ?string => Telefono::normalizar($valor));
    }

    public function marcarAtendido(): void
    {
        $this->forceFill(['atendido' => true, 'atendido_at' => now()])->save();
    }
}
