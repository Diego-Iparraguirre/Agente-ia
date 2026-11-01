<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Profile of the organization (single row): receiver of the payment receipts.
 * A RUC receives an electronic invoice; a DNI receives an electronic sales receipt.
 */
class Empresa extends Model
{
    public const RUC = 'RUC';

    public const DNI = 'DNI';

    protected $table = 'empresa';

    protected $fillable = [
        'tipo_documento',
        'numero_documento',
        'razon_social',
        'direccion',
        'correo',
    ];

    /**
     * Current organization profile, if it was registered.
     */
    public static function actual(): ?self
    {
        return self::query()->oldest('id')->first();
    }

    /**
     * Create or update the single organization profile.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function guardarPerfil(array $datos): self
    {
        $empresa = self::actual() ?? new self;
        $empresa->fill($datos)->save();

        return $empresa;
    }

    public function esRuc(): bool
    {
        return $this->tipo_documento === self::RUC;
    }

    /**
     * Receipt type that corresponds to this receiver.
     */
    public function tipoComprobante(): string
    {
        return $this->esRuc() ? Comprobante::FACTURA : Comprobante::BOLETA;
    }

    /**
     * @return array{tipo_documento: string, numero_documento: string, razon_social: string, direccion: string, correo: string}
     */
    public function datosReceptor(): array
    {
        return $this->only(['tipo_documento', 'numero_documento', 'razon_social', 'direccion', 'correo']);
    }
}
