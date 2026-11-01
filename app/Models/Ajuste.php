<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key / value system setting (see App\Services\Configuracion\Ajustes).
 */
class Ajuste extends Model
{
    protected $table = 'ajuste';

    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['clave', 'valor'];
}
