<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrigenCandidato extends Model
{
    protected $table = 'origen_candidato';

    protected $fillable = ['nombre_origen'];

    public $timestamps = false;
}
