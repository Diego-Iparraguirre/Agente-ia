<?php

namespace App\Http\Requests\Configuracion;

use App\Models\Empresa;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Validation shared by the organization profile (Configuración) and the
 * billing data entered at checkout: RUC (11 digits) or DNI (8 digits).
 */
final class ReglasEmpresa
{
    /**
     * @return array<string, array<mixed>>
     */
    public static function reglas(?string $tipoDocumento): array
    {
        return [
            'tipo_documento' => ['required', Rule::in([Empresa::RUC, Empresa::DNI])],
            'numero_documento' => ['required', 'string', self::documentoValido($tipoDocumento)],
            'razon_social' => ['required', 'string', 'max:150'],
            'direccion' => ['required', 'string', 'max:255'],
            'correo' => ['required', 'email', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function atributos(): array
    {
        return [
            'tipo_documento' => 'tipo de documento',
            'numero_documento' => 'número de documento',
            'razon_social' => 'razón social o nombre',
            'direccion' => 'dirección',
            'correo' => 'correo',
        ];
    }

    /**
     * Remove spaces from the document number before validating.
     *
     * @return array<string, ?string>
     */
    public static function normalizar(array $datos): array
    {
        return [
            'tipo_documento' => isset($datos['tipo_documento']) ? mb_strtoupper(trim((string) $datos['tipo_documento'])) : null,
            'numero_documento' => preg_replace('/\D+/', '', (string) ($datos['numero_documento'] ?? '')) ?: null,
        ];
    }

    private static function documentoValido(?string $tipoDocumento): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar) use ($tipoDocumento): void {
            $valor = (string) $valor;

            if ($tipoDocumento === Empresa::RUC && ! preg_match('/^(10|15|17|20)\d{9}$/', $valor)) {
                $fallar('El RUC debe tener 11 dígitos y empezar con 10, 15, 17 o 20.');
            }

            if ($tipoDocumento === Empresa::DNI && ! preg_match('/^\d{8}$/', $valor)) {
                $fallar('El DNI debe tener 8 dígitos.');
            }
        };
    }
}
