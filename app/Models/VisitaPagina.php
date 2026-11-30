<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VisitaPagina extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['ip'];

    public function scopeDeHoy(Builder $query): Builder
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeDeUltimosDias(Builder $query, int $dias): Builder
    {
        return $query->whereDate('created_at', '>=', today()->subDays($dias - 1));
    }
}
