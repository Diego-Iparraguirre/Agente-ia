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

    /**
     * External candidate this person was hired from (CV / LinkedIn), if any.
     */
    public function candidatoOrigen(): HasOne
    {
        return $this->hasOne(CandidatoExterno::class, 'fk_persona_contratada');
    }

    /**
     * Required employee data that is missing or invalid (all of it is mandatory).
     *
     * @return list<string>
     */
    public function camposFaltantes(): array
    {
        $sinDato = fn (?string $valor): bool => $valor === null || trim($valor) === '' || mb_strtolower(trim($valor)) === 'desconocido';

        return array_keys(array_filter([
            'Nombres' => $sinDato($this->nombres),
            'Apellidos' => $sinDato($this->apellidos),
            'Celular (9 dígitos)' => ! preg_match('/^[0-9]{9}$/', (string) $this->celular),
            'Correo' => $sinDato($this->correo),
            'Habilidades técnicas' => $this->habilidadesTecnicas() === [],
            'Habilidades blandas' => $this->habilidadesBlandas() === [],
        ]));
    }

    public function estaCompleta(): bool
    {
        return $this->camposFaltantes() === [];
    }
}
