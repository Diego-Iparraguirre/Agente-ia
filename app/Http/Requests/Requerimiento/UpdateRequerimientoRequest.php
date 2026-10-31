<?php

namespace App\Http\Requests\Requerimiento;

use App\Models\Requerimiento;
use App\Models\Rol;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequerimientoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * Un requerimiento firmado es inmutable: cualquier intento de edición
     * responde con HTTP 403.
     */
    public function authorize(): bool
    {
        $requerimiento = $this->route('requerimiento');

        return $requerimiento instanceof Requerimiento && ! $requerimiento->estaFirmado();
    }

    /**
     * Normalize the skills sent by the form (comma separated) into arrays.
     */
    protected function prepareForValidation(): void
    {
        $titulo = $this->input('titulo');

        if (is_string($titulo)) {
            $this->merge([
                'titulo' => trim((string) preg_replace('/\s+/u', ' ', $titulo)),
            ]);
        }

        foreach (['habilidades_tecnicas', 'habilidades_blandas'] as $campo) {
            $valor = $this->input($campo);

            if (is_string($valor)) {
                $habilidades = array_map('trim', explode(',', $valor));
                $this->merge([$campo => array_values(array_filter($habilidades))]);
            }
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
            'titulo' => ['required', 'string', 'max:60'],
            'cantidad_vacantes' => ['required', 'integer', 'min:1'],
            'fecha_limite' => ['nullable', 'date'],
            'fk_departamento' => ['required', 'integer', 'exists:departamento,id'],
            'fk_modalidad' => ['required', 'integer', 'exists:modalidad,id'],
            'fk_reclutador' => [
                'required',
                'integer',
                Rule::exists('empleado', 'id')
                    ->where('fk_rol', Rol::RECLUTADOR)
                    ->where('activo', true),
            ],
            'habilidades_tecnicas' => ['nullable', 'array'],
            'habilidades_tecnicas.*' => ['string', 'max:255'],
            'habilidades_blandas' => ['nullable', 'array'],
            'habilidades_blandas.*' => ['string', 'max:255'],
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
            'titulo' => 'título',
            'cantidad_vacantes' => 'cantidad de vacantes',
            'fecha_limite' => 'fecha límite',
            'fk_departamento' => 'departamento',
            'fk_modalidad' => 'modalidad',
            'fk_reclutador' => 'reclutador',
            'habilidades_tecnicas' => 'habilidades técnicas',
            'habilidades_blandas' => 'habilidades blandas',
        ];
    }
}
