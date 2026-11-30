<?php

namespace App\Http\Requests\Inicio;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Public upload of a PDF to check that it is identical to a document issued by the system.
 */
class VerificarArchivoRequest extends FormRequest
{
    /**
     * Errors go to their own bag so they only show under the file form.
     *
     * @var string
     */
    protected $errorBag = 'verificacionArchivo';

    /**
     * Where to return on a validation error: the verification section of the landing page.
     *
     * @var string
     */
    protected $redirect = '/#verificar';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'archivo' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Selecciona el archivo PDF que quieres verificar.',
            'archivo.file' => 'No se pudo leer el archivo. Inténtalo de nuevo.',
            'archivo.mimes' => 'El archivo debe ser un PDF.',
            'archivo.max' => 'El archivo no debe superar los 10 MB.',
        ];
    }
}
