<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Persona extends Model
{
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
     * Full name used across the recruitment pipeline.
     */
    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(function (): string {
            $nombre = trim(($this->nombres ?? '').' '.($this->apellidos ?? ''));

            return $nombre !== '' ? $nombre : 'Candidato sin nombre';
        });
    }

    /**
     * Technical skills stored in the persona JSON profile.
     *
     * @return list<string>
     */
    public function habilidadesTecnicas(): array
    {
        return $this->normalizarLista(data_get($this->habilidades, 'tecnicas', []));
    }

    /**
     * Soft skills stored in the persona JSON profile.
     *
     * @return list<string>
     */
    public function habilidadesBlandas(): array
    {
        return $this->normalizarLista(data_get($this->habilidades, 'blandas', []));
    }

    /**
     * @return list<string>
     */
    private function normalizarLista(mixed $habilidades): array
    {
        if (! is_array($habilidades)) {
            return [];
        }

        return collect($habilidades)
            ->filter(fn (mixed $habilidad): bool => is_string($habilidad) && trim($habilidad) !== '')
            ->map(fn (string $habilidad): string => trim($habilidad))
            ->unique()
            ->values()
            ->all();
    }
}
