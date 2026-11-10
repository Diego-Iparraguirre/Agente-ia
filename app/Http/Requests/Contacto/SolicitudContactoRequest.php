<?php

namespace App\Http\Requests\Contacto;

use App\Support\Telefono;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Public contact form of the landing page. The `sitio_web` field is a honeypot:
 * it is hidden from people, so a value means the request was sent by a bot.
 */
class SolicitudContactoRequest extends FormRequest
{
    /**
     * Errors go to their own bag so they only show in the contact section.
     *
     * @var string
     */
    protected $errorBag = 'contacto';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'celular' => Telefono::normalizar($this->input('celular')),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:150'],
            'empresa' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'email', 'max:100'],
            'celular' => ['nullable', 'regex:/^[0-9]{9}$/'],
            'fk_plan' => ['nullable', 'integer', 'exists:plan,id'],
            'mensaje' => ['required', 'string', 'min:10', 'max:2000'],
            'politica_privacidad' => ['accepted'],
            'sitio_web' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'celular.regex' => 'El celular debe tener 9 dígitos.',
            'mensaje.min' => 'Cuéntanos un poco más sobre lo que necesitas (mínimo 10 caracteres).',
            'politica_privacidad.accepted' => 'Debes aceptar la Política de Privacidad para enviar tu solicitud.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nombres' => 'nombre',
            'empresa' => 'empresa',
            'correo' => 'correo',
            'fk_plan' => 'plan de interés',
            'mensaje' => 'mensaje',
        ];
    }

    public function esSpam(): bool
    {
        return filled($this->input('sitio_web'));
    }

    /**
     * @return array{nombres: string, empresa: string, correo: string, celular: ?string, fk_plan: ?int, mensaje: string}
     */
    public function datosSolicitud(): array
    {
        return [
            'nombres' => $this->validated('nombres'),
            'empresa' => $this->validated('empresa'),
            'correo' => $this->validated('correo'),
            'celular' => $this->validated('celular'),
            'fk_plan' => $this->validated('fk_plan') !== null ? (int) $this->validated('fk_plan') : null,
            'mensaje' => $this->validated('mensaje'),
        ];
    }
}
