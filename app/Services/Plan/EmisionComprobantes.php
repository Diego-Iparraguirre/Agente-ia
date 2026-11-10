<?php

namespace App\Services\Plan;

use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\Pago;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use NumberFormatter;
use RuntimeException;

/**
 * Issues the electronic receipt of a simulated payment (academic prototype):
 * an invoice (F001) when the receiver has a RUC, a sales receipt (B001) with a DNI.
 * Plan prices already include IGV, so the taxable amount is total / (1 + IGV).
 */
class EmisionComprobantes
{
    private const DISCO = 'local';

    /**
     * Split a total that already includes IGV. Computed in cents so the parts
     * always add up exactly to the total.
     *
     * @return array{op_gravada: string, igv: string, total: string}
     */
    public function calcularMontos(string|float $total): array
    {
        $totalCentimos = (int) round(((float) $total) * 100);
        $gravadaCentimos = (int) round($totalCentimos / (1 + (float) config('facturacion.igv', 0.18)));

        $formato = fn (int $centimos): string => number_format($centimos / 100, 2, '.', '');

        return [
            'op_gravada' => $formato($gravadaCentimos),
            'igv' => $formato($totalCentimos - $gravadaCentimos),
            'total' => $formato($totalCentimos),
        ];
    }

    /**
     * Amount in words, as printed on Peruvian receipts: "SON: CUARENTA Y NUEVE CON 90/100 SOLES".
     */
    public function montoEnLetras(string|float $total): string
    {
        $totalCentimos = (int) round(((float) $total) * 100);
        $enteros = intdiv($totalCentimos, 100);
        $centimos = $totalCentimos % 100;

        $palabras = (new NumberFormatter('es', NumberFormatter::SPELLOUT))->format($enteros);

        return 'SON: '.mb_strtoupper($palabras).' CON '.str_pad((string) $centimos, 2, '0', STR_PAD_LEFT).'/100 SOLES';
    }

    /**
     * Issue the receipt of a payment (idempotent: returns the existing one).
     *
     * @param  array{tipo_documento: string, numero_documento: string, razon_social: string, direccion: string, correo: string}  $receptor
     */
    public function emitir(Pago $pago, array $receptor): Comprobante
    {
        $comprobante = DB::transaction(function () use ($pago, $receptor): Comprobante {
            $existente = Comprobante::query()->where('fk_pago', $pago->getKey())->lockForUpdate()->first();

            if ($existente) {
                return $existente;
            }

            $tipo = $receptor['tipo_documento'] === Empresa::RUC ? Comprobante::FACTURA : Comprobante::BOLETA;
            $serie = (string) config("facturacion.series.{$tipo}");

            // Lock the series to get a gap-free, unique correlative number.
            $ultimo = (int) Comprobante::query()->where('serie', $serie)->lockForUpdate()->max('correlativo');

            $emisor = config('facturacion.emisor');
            $montos = $this->calcularMontos((string) $pago->monto);
            $emitidoAt = now();
            $plan = $pago->suscripcion?->plan;

            $comprobante = new Comprobante([
                'fk_pago' => $pago->getKey(),
                'tipo' => $tipo,
                'serie' => $serie,
                'correlativo' => $ultimo + 1,
                'emisor_ruc' => $emisor['ruc'],
                'emisor_razon_social' => $emisor['razon_social'],
                'emisor_direccion' => $emisor['direccion'],
                'emisor_correo' => $emisor['correo'],
                'receptor_tipo_documento' => $receptor['tipo_documento'],
                'receptor_numero_documento' => $receptor['numero_documento'],
                'receptor_razon_social' => $receptor['razon_social'],
                'receptor_direccion' => $receptor['direccion'],
                'receptor_correo' => $receptor['correo'],
                'descripcion' => 'Suscripción Plan '.($plan?->nombre_plan ?? 'Superior').($plan?->permiteAgentes() === false ? ' - Gestión de reclutamiento' : ' - Acceso Agentes IA'),
                'moneda' => (string) config('facturacion.moneda', 'PEN'),
                ...$montos,
                'emitido_at' => $emitidoAt,
            ]);

            $comprobante->hash = hash('sha256', implode('|', [
                $comprobante->emisor_ruc,
                $comprobante->codigoTipo(),
                $comprobante->numero(),
                $comprobante->receptor_tipo_documento,
                $comprobante->receptor_numero_documento,
                $comprobante->op_gravada,
                $comprobante->igv,
                $comprobante->total,
                $emitidoAt->toIso8601String(),
                $pago->transaccion_id,
            ]));

            $comprobante->save();

            return $comprobante;
        });

        if (! $comprobante->ruta_documento || ! Storage::disk(self::DISCO)->exists($comprobante->ruta_documento)) {
            $this->generarPdf($comprobante);
        }

        return $comprobante;
    }

    /**
     * Content of the SUNAT-style QR code.
     */
    public function contenidoQr(Comprobante $comprobante): string
    {
        return implode('|', [
            $comprobante->emisor_ruc,
            $comprobante->codigoTipo(),
            $comprobante->serie,
            str_pad((string) $comprobante->correlativo, 8, '0', STR_PAD_LEFT),
            $comprobante->igv,
            $comprobante->total,
            $comprobante->emitido_at->format('Y-m-d'),
            $comprobante->codigoDocumentoReceptor(),
            $comprobante->receptor_numero_documento,
            $comprobante->hash,
        ]);
    }

    /**
     * Render, store and hash the printable PDF of the receipt.
     */
    public function generarPdf(Comprobante $comprobante): void
    {
        $comprobante->loadMissing('pago');
        $ruta = 'comprobantes/'.$comprobante->nombreArchivo();

        $pdf = Pdf::loadView('planes.pdf.comprobante', [
            'comprobante' => $comprobante,
            'pago' => $comprobante->pago,
            'montoEnLetras' => $this->montoEnLetras((string) $comprobante->total),
            'contenidoQr' => $this->contenidoQr($comprobante),
        ])->setPaper('a4', 'portrait');

        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isFontSubsettingEnabled', true);

        if (! Storage::disk(self::DISCO)->put($ruta, $pdf->output())) {
            throw new RuntimeException('No se pudo guardar el comprobante de pago.');
        }

        $comprobante->forceFill([
            'ruta_documento' => $ruta,
            'hash_archivo' => hash_file('sha256', Storage::disk(self::DISCO)->path($ruta)) ?: null,
        ])->save();
    }
}
