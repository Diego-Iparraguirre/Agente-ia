<?php

namespace App\Http\Requests\Contratacion;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarFinContratoRequest extends FormRequest
{
    /**
     * Own error bag: the form lives in a modal that reopens itself with its errors.
     */
    protected $errorBag = 'finContrato';

    public function authorize(): bool
    {
        return $this->user()?->puedeGestionarPostulaciones() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fin_contrato' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fin_contrato.date' => 'La fecha de fin de contrato no es válida.',
            'fin_contrato.after_or_equal' => 'La fecha de fin de contrato no puede ser anterior a hoy.',
        ];
    }
}
