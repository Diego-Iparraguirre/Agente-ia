<?php

namespace App\Http\Requests\Postulacion;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubirCvRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to upload a CV.
     */
    public function authorize(): bool
    {
        return $this->user()?->puedeGestionarPostulaciones() === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'cv' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cv.required' => 'Selecciona el archivo del currículum.',
            'cv.mimes' => 'El currículum debe ser un archivo PDF.',
            'cv.max' => 'El currículum no debe superar los 10 MB.',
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
            'cv' => 'currículum',
        ];
    }
}
