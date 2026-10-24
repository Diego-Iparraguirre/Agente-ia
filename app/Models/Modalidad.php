<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Modalidad extends Model
{
    protected $table = 'modalidad';

    protected $fillable = ['nombre_modalidad'];

    public $timestamps = false;
}
