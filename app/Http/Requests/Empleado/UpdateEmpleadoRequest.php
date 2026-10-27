<?php

namespace App\Http\Requests\Empleado;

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
            'nombres' => ['required', 'string', 'max:150'],
            'apellidos' => ['required', 'string', 'max:150'],
            'celular' => ['required', 'regex:/^[0-9]{9}$/'],
            'correo' => ['nullable', 'email:rfc,dns', 'max:100'],
            'fk_rol' => ['required', 'exists:rol,id'],
            'habilidades_tecnicas' => ['nullable', 'array'],
            'habilidades_tecnicas.*' => ['string', 'max:50'],
            'habilidades_blandas' => ['nullable', 'array'],
            'habilidades_blandas.*' => ['string', 'max:50'],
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
