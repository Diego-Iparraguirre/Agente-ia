<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Persona extends Model
{
    protected $table = 'persona';

    protected $fillable = ['nombres', 'apellidos', 'celular', 'correo', 'habilidades'];

    protected $casts = ['habilidades' => 'array'];

    public $timestamps = false;
}
