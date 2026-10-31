<?php

namespace App\Models;

use App\Models\Concerns\DatosDePostulante;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * External candidate (CV or LinkedIn) kept outside the employee master data.
 * When hired, a `persona` + `empleado` is created and linked through `fk_persona_contratada`.
 */
class CandidatoExterno extends Model
{
    use DatosDePostulante;

    protected $table = 'candidato_externo';

    protected $fillable = [
        'nombres',
        'apellidos',
        'celular',
        'correo',
        'habilidades',
        'enlace_linkedin',
        'cv_ruta',
        'fk_persona_contratada',
        'contratado_at',
    ];

    protected $casts = [
        'habilidades' => 'array',
        'contratado_at' => 'datetime',
    ];

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'fk_candidato');
    }

    public function personaContratada(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'fk_persona_contratada');
    }

    public function estaContratado(): bool
    {
        return $this->fk_persona_contratada !== null;
    }

    /**
     * Fill only the empty attributes with new data (a later CV or scan may be more complete).
     *
     * @param  array<string, mixed>  $datos
     */
    public function completarCon(array $datos): void
    {
        foreach (['nombres', 'apellidos', 'celular', 'correo', 'enlace_linkedin', 'cv_ruta'] as $campo) {
            $nuevo = $datos[$campo] ?? null;
            $actual = $this->{$campo};

            if ($nuevo !== null && $nuevo !== '' && ($actual === null || $actual === '' || $actual === 'desconocido')) {
                $this->{$campo} = $nuevo;
            }
        }

        if (isset($datos['habilidades']) && $this->habilidadesTecnicas() === [] && $this->habilidadesBlandas() === []) {
            $this->habilidades = $datos['habilidades'];
        }
    }
}
