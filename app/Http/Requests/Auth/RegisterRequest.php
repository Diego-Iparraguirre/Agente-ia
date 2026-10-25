<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'politica_privacidad' => ['required', 'accepted'],
        ];
    }

    /**
     * Get the custom validation messages for the registration request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'politica_privacidad.required' => 'Debe aceptar las políticas de privacidad para continuar.',
            'politica_privacidad.accepted' => 'Debe aceptar las políticas de privacidad para continuar.',
        ];
    }
}
