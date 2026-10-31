<?php

namespace App\Models;

use App\Models\Concerns\DatosDePostulante;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Master record of the organization's people (employees). External candidates
 * live in `candidato_externo` and only get a `persona` when they are hired.
 */
class Persona extends Model
{
    use DatosDePostulante;

    protected $table = 'persona';

    protected $fillable = ['nombres', 'apellidos', 'celular', 'correo', 'habilidades'];

    protected $casts = ['habilidades' => 'array'];

    public $timestamps = false;

    public function empleado(): HasOne
    {
        return $this->hasOne(Empleado::class, 'fk_persona');
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'fk_persona');
    }
}
