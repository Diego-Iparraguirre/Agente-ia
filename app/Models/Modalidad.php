<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Modalidad extends Model
{
    protected $table = 'modalidad';

    protected $fillable = ['nombre_modalidad'];

    public $timestamps = false;

    public function requerimientos(): HasMany
    {
        return $this->hasMany(Requerimiento::class, 'fk_modalidad');
    }
}
