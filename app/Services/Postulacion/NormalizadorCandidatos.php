<?php

namespace App\Services\Postulacion;

use App\Support\Telefono;

/**
 * Normalizes candidate payloads coming from n8n (CV extraction and LinkedIn scans).
 * It tolerates the variants that LLM outputs usually produce: wrapped payloads,
 * JSON strings, full names in a single field and "null"-like placeholders.
 */
class NormalizadorCandidatos
{
    /**
     * Normalize any candidate payload coming from the request or n8n.
     *
     * @param  array<string, mixed>  $datos
     * @return array{nombres: string, apellidos: string, celular: ?string, correo: ?string, enlace_perfil: ?string, habilidades: array{tecnicas: list<string>, blandas: list<string>}}
     */
    public function normalizarCandidato(array $datos): array
    {
        $habilidades = $datos['habilidades'] ?? [];

        $tecnicas = data_get($habilidades, 'tecnicas')
            ?? $datos['habilidades_tecnicas']
            ?? [];
        $blandas = data_get($habilidades, 'blandas')
            ?? $datos['habilidades_blandas']
            ?? [];

        $nombres = $this->primerTexto($datos, ['nombres', 'nombre', 'name', 'nombre_completo', 'full_name']);
        $apellidos = $this->primerTexto($datos, ['apellidos', 'apellido', 'last_name']);

        // LLMs often return the full name in a single field: split it when surnames are missing.
        if ($nombres !== null && $apellidos === null) {
            [$nombres, $apellidos] = $this->dividirNombreCompleto($nombres);
        }

        return [
            'nombres' => $nombres ?? 'desconocido',
            'apellidos' => $apellidos ?? 'desconocido',
            'celular' => Telefono::normalizar($this->primerTexto($datos, ['celular', 'telefono', 'phone'])),
            'correo' => $this->primerTexto($datos, ['correo', 'email']),
            'enlace_perfil' => $this->primerTexto($datos, ['enlace_perfil', 'linkedin_url', 'linkedin', 'perfil', 'profile_url', 'url']),
            'habilidades' => [
                'tecnicas' => $this->normalizarHabilidades($tecnicas),
                'blandas' => $this->normalizarHabilidades($blandas),
            ],
        ];
    }

    /**
     * Extract one candidate from a potentially wrapped n8n response.
     *
     * @return array<string, mixed>
     */
    public function extraerCandidatoDesdeRespuesta(mixed $payload): array
    {
        if (is_string($payload)) {
            $decodificado = json_decode($payload, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decodificado)) {
                return $this->extraerCandidatoDesdeRespuesta($decodificado);
            }

            return [];
        }

        if (! is_array($payload)) {
            return [];
        }

        foreach (['candidato', 'persona', 'data', 'output', 'response', 'resultado'] as $clave) {
            if (isset($payload[$clave])) {
                $candidato = $this->extraerCandidatoDesdeRespuesta($payload[$clave]);

                if ($candidato !== []) {
                    return $candidato;
                }
            }
        }

        if (isset($payload['text']) || isset($payload['output']) || isset($payload['content'])) {
            return $this->extraerCandidatoDesdeRespuesta($payload['text'] ?? $payload['output'] ?? $payload['content']);
        }

        return $payload;
    }

    /**
     * Extract a bounded list of candidates from an n8n response.
     *
     * @return array<int, array<string, mixed>>
     */
    public function extraerListaCandidatos(mixed $payload): array
    {
        if (is_string($payload)) {
            $payload = json_decode($payload, true);
        }

        if (! is_array($payload)) {
            return [];
        }

        if (array_is_list($payload)) {
            return array_values(array_filter($payload, 'is_array'));
        }

        foreach (['candidatos', 'perfiles', 'data', 'results', 'items', 'output'] as $clave) {
            if (isset($payload[$clave])) {
                $lista = $this->extraerListaCandidatos($payload[$clave]);

                if ($lista !== []) {
                    return $lista;
                }
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function normalizarHabilidades(mixed $habilidades): array
    {
        if (is_string($habilidades)) {
            $decodificadas = json_decode($habilidades, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decodificadas)) {
                $habilidades = $decodificadas;
            } else {
                $habilidades = explode(',', $habilidades);
            }
        }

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

    private function textoONulo(mixed $valor): ?string
    {
        if (! is_scalar($valor) || is_bool($valor)) {
            return null;
        }

        $texto = trim((string) $valor);

        // Placeholders that LLMs return as text instead of a real null.
        $vacios = ['', 'null', 'none', 'nil', 'undefined', 'n/a', 'na', 'n.a.', '-', '--', 'sin dato', 'sin datos', 'no disponible', 'desconocido'];

        return in_array(mb_strtolower($texto), $vacios, true) ? null : $texto;
    }

    /**
     * First non-empty text value among the given keys.
     *
     * @param  array<string, mixed>  $datos
     * @param  list<string>  $claves
     */
    private function primerTexto(array $datos, array $claves): ?string
    {
        foreach ($claves as $clave) {
            $texto = $this->textoONulo($datos[$clave] ?? null);

            if ($texto !== null) {
                return $texto;
            }
        }

        return null;
    }

    /**
     * Split a full name into given names and surnames.
     * Follows the Peruvian convention: the last two words are the surnames
     * (only the last one when the name has two words).
     *
     * @return array{0: string, 1: ?string}
     */
    private function dividirNombreCompleto(string $nombreCompleto): array
    {
        $partes = preg_split('/\s+/u', trim($nombreCompleto)) ?: [];

        if (count($partes) < 2) {
            return [$nombreCompleto, null];
        }

        $cantidadApellidos = count($partes) >= 3 ? 2 : 1;

        return [
            implode(' ', array_slice($partes, 0, -$cantidadApellidos)),
            implode(' ', array_slice($partes, -$cantidadApellidos)),
        ];
    }
}
