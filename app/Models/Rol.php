<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    /**
     * Identifier of the recruiter role in the `rol` master table.
     */
    public const RECLUTADOR = 2;

    protected $table = 'rol';

    protected $fillable = ['nombre_rol'];

    public $timestamps = false;
}
