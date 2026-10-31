<?php

namespace App\Services\Postulacion;

/**
 * Matches a candidate's technical skills against the technical skills required
 * by a requirement (case and surrounding spaces are ignored). Soft skills are
 * not considered because LinkedIn profiles often do not include them.
 */
class CoincidenciaHabilidades
{
    /**
     * @param  list<string>  $requeridas
     * @param  list<string>  $dePersona
     * @return array{coincidencias: list<string>, porcentaje: int}
     */
    public function calcular(array $requeridas, array $dePersona): array
    {
        $normalizadasPersona = array_map(fn (string $habilidad): string => $this->normalizar($habilidad), $dePersona);

        $coincidencias = array_values(array_filter(
            $requeridas,
            fn (string $habilidad): bool => in_array($this->normalizar($habilidad), $normalizadasPersona, true)
        ));

        $total = count($requeridas);

        return [
            'coincidencias' => $coincidencias,
            'porcentaje' => $total > 0 ? (int) round((count($coincidencias) / $total) * 100) : 0,
        ];
    }

    /**
     * Whether a single skill is one of the required ones.
     *
     * @param  list<string>  $requeridas
     */
    public function coincide(string $habilidad, array $requeridas): bool
    {
        $normalizada = $this->normalizar($habilidad);

        foreach ($requeridas as $requerida) {
            if ($this->normalizar($requerida) === $normalizada) {
                return true;
            }
        }

        return false;
    }

    private function normalizar(string $habilidad): string
    {
        return mb_strtolower(trim($habilidad));
    }
}
