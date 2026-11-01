<?php

namespace App\Http\Requests\Configuracion;

use Illuminate\Foundation\Http\FormRequest;

class ActualizarEmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->puedeGestionarPlan() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(ReglasEmpresa::normalizar($this->all()));
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return ReglasEmpresa::reglas($this->input('tipo_documento'));
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ReglasEmpresa::atributos();
    }
}
