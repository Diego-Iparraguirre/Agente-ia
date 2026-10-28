<?php

namespace App\Http\Requests\Requerimiento;

use App\Models\Requerimiento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AprobarRequerimientoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to sign the requirement.
     */
    public function authorize(): bool
    {
        $requerimiento = $this->route('requerimiento');

        return $this->user()?->puedeFirmar() === true
            && $requerimiento instanceof Requerimiento
            && ! $requerimiento->estaFirmado();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => ['bail', 'required', 'string', 'current_password'],
            'requerimiento_id' => ['nullable', 'integer'],
            'origen' => ['nullable', 'string', 'max:20'],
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
            'password.required' => 'Ingresa tu contraseña actual.',
            'password.current_password' => 'Contraseña incorrecta',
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
            'password' => 'contraseña',
        ];
    }
}
