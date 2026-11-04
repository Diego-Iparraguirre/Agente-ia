<?php

namespace App\Http\Requests\Plan;

use App\Http\Requests\Configuracion\ReglasEmpresa;
use App\Models\Pago;
use App\Support\Telefono;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Simulated checkout (academic prototype): only the format of the data is
 * validated; no real payment is processed and card data is never stored.
 */
class ConfirmarPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->puedeGestionarPlan() === true;
    }

    /**
     * Normalize the inputs before validating (remove spaces and separators).
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            ...ReglasEmpresa::normalizar($this->all()),
            'celular' => Telefono::normalizar((string) $this->input('celular')),
            'numero_tarjeta' => preg_replace('/\D+/', '', (string) $this->input('numero_tarjeta')) ?: null,
            'nombre_titular' => trim((string) $this->input('nombre_titular')) ?: null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $billetera = [Pago::METODO_YAPE, Pago::METODO_PLIN];

        return [
            // Billing data (receiver of the electronic receipt).
            ...ReglasEmpresa::reglas($this->input('tipo_documento')),

            'metodo' => ['required', Rule::in(Pago::METODOS)],

            'celular' => [Rule::requiredIf(in_array($this->input('metodo'), $billetera, true)), 'nullable', 'regex:/^9\d{8}$/'],
            'codigo_operacion' => [Rule::requiredIf(in_array($this->input('metodo'), $billetera, true)), 'nullable', 'regex:/^\d{6,8}$/'],

            'numero_tarjeta' => [Rule::requiredIf($this->input('metodo') === Pago::METODO_TARJETA), 'nullable', 'digits:16'],
            'nombre_titular' => [Rule::requiredIf($this->input('metodo') === Pago::METODO_TARJETA), 'nullable', 'string', 'max:80'],
            'vencimiento' => [Rule::requiredIf($this->input('metodo') === Pago::METODO_TARJETA), 'nullable', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/', $this->vencimientoFuturo()],
            'cvv' => [Rule::requiredIf($this->input('metodo') === Pago::METODO_TARJETA), 'nullable', 'digits:3'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'celular.regex' => 'Ingresa un celular válido de 9 dígitos que empiece con 9.',
            'codigo_operacion.regex' => 'El código de operación debe tener entre 6 y 8 dígitos.',
            'numero_tarjeta.digits' => 'El número de tarjeta debe tener 16 dígitos.',
            'vencimiento.regex' => 'Usa el formato MM/AA.',
            'cvv.digits' => 'El CVV debe tener 3 dígitos.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...ReglasEmpresa::atributos(),
            'metodo' => 'método de pago',
            'celular' => 'celular',
            'codigo_operacion' => 'código de operación',
            'numero_tarjeta' => 'número de tarjeta',
            'nombre_titular' => 'nombre del titular',
            'vencimiento' => 'vencimiento',
            'cvv' => 'CVV',
        ];
    }

    /**
     * Masked, non-sensitive data persisted with the simulated payment.
     *
     * @return array{metodo: string, celular: ?string, referencia: string}
     */
    public function datosPago(): array
    {
        $metodo = (string) $this->validated('metodo');

        if ($metodo === Pago::METODO_TARJETA) {
            $numero = (string) $this->validated('numero_tarjeta');

            return [
                'metodo' => $metodo,
                'celular' => null,
                'referencia' => $this->marcaTarjeta($numero).' •••• '.substr($numero, -4),
            ];
        }

        $celular = (string) $this->validated('celular');

        return [
            'metodo' => $metodo,
            'celular' => $celular,
            'referencia' => ucfirst($metodo).' •••• '.substr($celular, -3).' · Op. '.$this->validated('codigo_operacion'),
        ];
    }

    /**
     * Billing data of the receiver of the electronic receipt.
     *
     * @return array{tipo_documento: string, numero_documento: string, razon_social: string, direccion: string, correo: string}
     */
    public function datosReceptor(): array
    {
        return $this->safe()->only(['tipo_documento', 'numero_documento', 'razon_social', 'direccion', 'correo']);
    }

    private function marcaTarjeta(string $numero): string
    {
        return match (true) {
            str_starts_with($numero, '4') => 'Visa',
            (bool) preg_match('/^5[1-5]/', $numero) => 'Mastercard',
            (bool) preg_match('/^3[47]/', $numero) => 'Amex',
            default => 'Tarjeta',
        };
    }

    private function vencimientoFuturo(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar): void {
            if (! is_string($valor) || ! preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $valor, $partes)) {
                return;
            }

            $finDeMes = now()->setDate(2000 + (int) $partes[2], (int) $partes[1], 1)->endOfMonth();

            if ($finDeMes->isPast()) {
                $fallar('La tarjeta está vencida.');
            }
        };
    }
}
