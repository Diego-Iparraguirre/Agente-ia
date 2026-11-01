<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    /**
     * Identifier of the recruiter role in the `rol` master table.
     */
    public const RECLUTADOR = 2;

    /**
     * Name of the default role given to hired external candidates.
     */
    public const COLABORADOR = 'Colaborador';

    protected $table = 'rol';

    protected $fillable = ['nombre_rol'];

    public $timestamps = false;
}
