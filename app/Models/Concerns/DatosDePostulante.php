<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Shared profile helpers for anybody who can apply to a requirement:
 * internal people (`Persona`) and external candidates (`CandidatoExterno`).
 * Expects the attributes `nombres`, `apellidos` and `habilidades` ({tecnicas, blandas}).
 */
trait DatosDePostulante
{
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
     * @return list<string>
     */
    public function habilidadesTecnicas(): array
    {
        return $this->normalizarListaHabilidades(data_get($this->habilidades, 'tecnicas', []));
    }

    /**
     * @return list<string>
     */
    public function habilidadesBlandas(): array
    {
        return $this->normalizarListaHabilidades(data_get($this->habilidades, 'blandas', []));
    }

    /**
     * @return list<string>
     */
    private function normalizarListaHabilidades(mixed $habilidades): array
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
