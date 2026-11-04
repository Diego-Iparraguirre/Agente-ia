<?php

namespace App\Http\Requests\Postulacion;

use App\Models\Postulacion;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * Hiring an external candidate creates an employee, so the role is required.
 */
class ContratarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->puedeGestionarPostulaciones() === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fk_rol' => [Rule::requiredIf(fn (): bool => $this->requiereEmpleadoNuevo()), 'nullable', 'integer', 'exists:rol,id'],
            'fin_contrato' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fk_rol.required' => 'Selecciona el rol del nuevo empleado para contratar al candidato externo.',
            'fk_rol.exists' => 'El rol seleccionado no es válido.',
            'fin_contrato.date' => 'La fecha de fin de contrato no es válida.',
            'fin_contrato.after_or_equal' => 'La fecha de fin de contrato no puede ser anterior a hoy.',
        ];
    }

    /**
     * Whether the hire turns an external candidate into a new employee.
     */
    public function requiereEmpleadoNuevo(): bool
    {
        $postulacion = $this->route('postulacion');

        return $postulacion instanceof Postulacion && $postulacion->esExterna() && $postulacion->fk_persona === null;
    }

    /**
     * Report validation problems as a warning notification (the hire modal has no field errors area).
     */
    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        throw new HttpResponseException(back()->with('warning', $validator->errors()->first()));
    }
}
