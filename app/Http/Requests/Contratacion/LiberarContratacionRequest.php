<?php

namespace App\Http\Requests\Contratacion;

use App\Models\Postulacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LiberarContratacionRequest extends FormRequest
{
    /**
     * Own error bag: the form lives in a modal that reopens itself with its errors.
     */
    protected $errorBag = 'liberacion';

    public function authorize(): bool
    {
        return $this->user()?->puedeGestionarPostulaciones() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reabrir_vacante' => $this->boolean('reabrir_vacante'),
            'deshabilitar_empleado' => $this->boolean('deshabilitar_empleado'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', Rule::in(array_keys(Postulacion::MOTIVOS_LIBERACION))],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'observacion' => ['nullable', 'string', 'max:255'],
            'reabrir_vacante' => ['boolean'],
            'deshabilitar_empleado' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Selecciona el motivo de la liberación.',
            'motivo.in' => 'El motivo seleccionado no es válido.',
            'fecha.required' => 'Indica la fecha de liberación.',
            'fecha.date' => 'La fecha de liberación no es válida.',
            'fecha.before_or_equal' => 'La fecha de liberación no puede ser futura.',
            'observacion.max' => 'La observación no puede superar los 255 caracteres.',
        ];
    }
}
