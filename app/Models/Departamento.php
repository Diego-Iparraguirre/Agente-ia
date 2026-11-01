<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Departamento extends Model
{
    protected $table = 'departamento';

    protected $fillable = ['nombre_departamento'];

    public $timestamps = false;

    public function requerimientos(): HasMany
    {
        return $this->hasMany(Requerimiento::class, 'fk_departamento');
    }
}
