<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Electronic invoice / sales receipt of a simulated payment (academic prototype).
 */
class Comprobante extends Model
{
    public const FACTURA = 'factura';

    public const BOLETA = 'boleta';

    protected $table = 'comprobante';

    protected $fillable = [
        'fk_pago',
        'tipo',
        'serie',
        'correlativo',
        'emisor_ruc',
        'emisor_razon_social',
        'emisor_direccion',
        'emisor_correo',
        'receptor_tipo_documento',
        'receptor_numero_documento',
        'receptor_razon_social',
        'receptor_direccion',
        'receptor_correo',
        'descripcion',
        'moneda',
        'op_gravada',
        'igv',
        'total',
        'hash',
        'ruta_documento',
        'hash_archivo',
        'emitido_at',
    ];

    protected $casts = [
        'correlativo' => 'integer',
        'op_gravada' => 'decimal:2',
        'igv' => 'decimal:2',
        'total' => 'decimal:2',
        'emitido_at' => 'datetime',
    ];

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class, 'fk_pago');
    }

    /**
     * Full number, for example F001-00000001.
     */
    public function numero(): string
    {
        return $this->serie.'-'.str_pad((string) $this->correlativo, 8, '0', STR_PAD_LEFT);
    }

    public function esFactura(): bool
    {
        return $this->tipo === self::FACTURA;
    }

    public function tipoEtiqueta(): string
    {
        return $this->esFactura() ? 'Factura electrónica' : 'Boleta de venta electrónica';
    }

    /**
     * SUNAT document type code (01 invoice, 03 sales receipt).
     */
    public function codigoTipo(): string
    {
        return $this->esFactura() ? '01' : '03';
    }

    /**
     * SUNAT identity document code of the receiver (6 RUC, 1 DNI).
     */
    public function codigoDocumentoReceptor(): string
    {
        return $this->receptor_tipo_documento === Empresa::RUC ? '6' : '1';
    }

    public function nombreArchivo(): string
    {
        return ($this->esFactura() ? 'factura_' : 'boleta_').$this->numero().'.pdf';
    }
}
