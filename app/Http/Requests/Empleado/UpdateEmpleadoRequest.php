<?php

namespace App\Http\Requests\Empleado;

use App\Support\Telefono;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmpleadoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize the skills sent by the form (JSON or comma separated) into arrays.
     */
    protected function prepareForValidation(): void
    {
        // +51 987 654 321 → 987654321 (never truncated: invalid numbers keep their digits).
        if ($this->has('celular')) {
            $this->merge(['celular' => Telefono::normalizar((string) $this->input('celular'))]);
        }

        foreach (['habilidades_tecnicas', 'habilidades_blandas'] as $campo) {
            $valor = $this->input($campo);

            if (is_string($valor)) {
                $decodificadas = json_decode($valor, true);

                $valor = json_last_error() === JSON_ERROR_NONE && is_array($decodificadas)
                    ? $decodificadas
                    : explode(',', $valor);
            }

            if (is_array($valor)) {
                $valor = collect($valor)
                    ->filter(fn (mixed $habilidad): bool => is_string($habilidad) && trim($habilidad) !== '')
                    ->map(fn (string $habilidad): string => trim($habilidad))
                    ->unique()
                    ->values()
                    ->all();
            }

            $this->merge([$campo => $valor]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Every employee field is mandatory (hired external candidates must complete them).
            'nombres' => ['required', 'string', 'max:150', 'not_in:desconocido,Desconocido,DESCONOCIDO'],
            'apellidos' => ['required', 'string', 'max:150', 'not_in:desconocido,Desconocido,DESCONOCIDO'],
            'celular' => ['required', 'regex:/^[0-9]{9}$/'],
            'correo' => ['required', 'email:rfc,dns', 'max:100'],
            'fk_rol' => ['required', 'exists:rol,id'],
            'habilidades_tecnicas' => ['required', 'array', 'min:1'],
            'habilidades_tecnicas.*' => ['string', 'max:50'],
            'habilidades_blandas' => ['required', 'array', 'min:1'],
            'habilidades_blandas.*' => ['string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombres.not_in' => 'Ingresa los nombres reales del empleado.',
            'apellidos.not_in' => 'Ingresa los apellidos reales del empleado.',
            'celular.regex' => 'El celular debe tener 9 dígitos (se acepta con +51).',
            'correo.email' => 'Ingresa un correo válido cuyo dominio reciba correos (por ejemplo @gmail.com o el de tu empresa). Los dominios de ejemplo como @example.com no se aceptan.',
            'correo.required' => 'El correo es obligatorio.',
            'habilidades_tecnicas.required' => 'Registra al menos una habilidad técnica.',
            'habilidades_tecnicas.min' => 'Registra al menos una habilidad técnica.',
            'habilidades_blandas.required' => 'Registra al menos una habilidad blanda.',
            'habilidades_blandas.min' => 'Registra al menos una habilidad blanda.',
        ];
    }

    /**
     * Get custom attribute names for validation errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nombres' => 'nombres',
            'apellidos' => 'apellidos',
            'celular' => 'celular',
            'correo' => 'correo',
            'fk_rol' => 'rol',
            'habilidades_tecnicas' => 'habilidades técnicas',
            'habilidades_blandas' => 'habilidades blandas',
        ];
    }
}
