@php
    $qrBase64 = base64_encode(
        \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(120)->margin(1)->generate($contenidoQr)
    );
    $tipoDocumento = mb_strtoupper($comprobante->tipoEtiqueta());
    $soles = fn ($monto): string => 'S/ '.number_format((float) $monto, 2);
    $metodo = $pago?->metodoEtiqueta() ?? '—';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $comprobante->tipoEtiqueta() }} {{ $comprobante->numero() }}</title>
    <meta name="author" content="{{ $comprobante->emisor_razon_social }}">
    <style>
        @page { margin: 28px 32px 30px 32px; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #1c1917; font-family: "DejaVu Sans", sans-serif; font-size: 9.5px; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }

        .header { margin-bottom: 16px; }
        .brand-mark { width: 38px; height: 38px; background-color: #78350f; color: #fff; font-size: 18px; font-weight: bold; text-align: center; line-height: 38px; }
        .brand-name { font-size: 14px; font-weight: bold; }
        .muted { color: #78716c; }
        .small { font-size: 8px; }

        .doc-box { border: 2px solid #78350f; text-align: center; padding: 10px 8px; }
        .doc-box .ruc { font-size: 11px; font-weight: bold; }
        .doc-box .tipo { margin: 6px 0; padding: 5px 0; background-color: #78350f; color: #fff; font-size: 11px; font-weight: bold; letter-spacing: .5px; }
        .doc-box .numero { font-size: 13px; font-weight: bold; }

        .section { margin-bottom: 12px; border: 1px solid #e7e5e4; }
        .section-title { background-color: #faf7f2; padding: 5px 8px; font-size: 8px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #57534e; border-bottom: 1px solid #e7e5e4; }
        .grid td { padding: 4px 8px; }
        .label { width: 28%; color: #78716c; }

        .detalle th { background-color: #f9f7f4; padding: 6px 8px; font-size: 8px; text-transform: uppercase; letter-spacing: .5px; color: #44403c; text-align: left; border-bottom: 1px solid #e7e5e4; }
        .detalle td { padding: 7px 8px; border-bottom: 1px solid #f5f5f4; }
        .num { text-align: right; white-space: nowrap; }

        .liquidacion td { padding: 5px 8px; }
        .liquidacion .total td { border-top: 2px solid #1c1917; font-size: 11px; font-weight: bold; }
        .letras { margin: 0 0 12px 0; padding: 8px; border: 1px dashed #d6d3d1; font-weight: bold; }

        .footer td { vertical-align: middle; }
        .hash { font-family: "DejaVu Sans Mono", monospace; font-size: 7.5px; word-break: break-all; }
        .leyenda { margin-top: 10px; text-align: center; font-size: 7.5px; color: #78716c; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width: 62%; padding-right: 16px;">
                <table>
                    <tr>
                        <td style="width: 46px;"><div class="brand-mark">D</div></td>
                        <td>
                            <div class="brand-name">{{ $comprobante->emisor_razon_social }}</div>
                            <div class="muted">{{ $comprobante->emisor_direccion }}</div>
                            <div class="muted">{{ $comprobante->emisor_correo }}</div>
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 38%;">
                <div class="doc-box">
                    <div class="ruc">RUC {{ $comprobante->emisor_ruc }}</div>
                    <div class="tipo">{{ $tipoDocumento }}</div>
                    <div class="numero">{{ $comprobante->numero() }}</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="section">
        <div class="section-title">Datos del comprobante</div>
        <table class="grid">
            <tr>
                <td class="label">Fecha de emisión</td>
                <td>{{ $comprobante->emitido_at->format('d/m/Y H:i') }}</td>
                <td class="label">Moneda</td>
                <td>Soles ({{ $comprobante->moneda }})</td>
            </tr>
            <tr>
                <td class="label">Forma de pago</td>
                <td>Contado · {{ $metodo }}</td>
                <td class="label">Transacción</td>
                <td>{{ $pago?->transaccion_id ?? '—' }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">{{ $comprobante->esFactura() ? 'Datos del adquiriente' : 'Datos del cliente' }}</div>
        <table class="grid">
            <tr>
                <td class="label">{{ $comprobante->receptor_tipo_documento }}</td>
                <td>{{ $comprobante->receptor_numero_documento }}</td>
            </tr>
            <tr>
                <td class="label">{{ $comprobante->esFactura() ? 'Razón social' : 'Nombre' }}</td>
                <td>{{ $comprobante->receptor_razon_social }}</td>
            </tr>
            <tr>
                <td class="label">Dirección</td>
                <td>{{ $comprobante->receptor_direccion }}</td>
            </tr>
            <tr>
                <td class="label">Correo</td>
                <td>{{ $comprobante->receptor_correo }}</td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Detalle</div>
        <table class="detalle">
            <thead>
                <tr>
                    <th style="width: 8%;">Cant.</th>
                    <th style="width: 10%;">Unidad</th>
                    <th>Descripción</th>
                    <th class="num" style="width: 18%;">Valor unitario</th>
                    <th class="num" style="width: 18%;">Valor de venta</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>ZZ</td>
                    <td>{{ $comprobante->descripcion }}</td>
                    <td class="num">{{ $soles($comprobante->op_gravada) }}</td>
                    <td class="num">{{ $soles($comprobante->op_gravada) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <table>
        <tr>
            <td style="width: 55%; padding-right: 16px;">
                <p class="letras">{{ $montoEnLetras }}</p>
                <p class="small muted">Valor unitario sin IGV. El precio del plan incluye IGV del {{ (int) round(config('facturacion.igv', 0.18) * 100) }}%.</p>
            </td>
            <td style="width: 45%;">
                <div class="section">
                    <div class="section-title">Liquidación</div>
                    <table class="liquidacion">
                        <tr>
                            <td>Op. gravada</td>
                            <td class="num">{{ $soles($comprobante->op_gravada) }}</td>
                        </tr>
                        <tr>
                            <td>IGV {{ (int) round(config('facturacion.igv', 0.18) * 100) }}%</td>
                            <td class="num">{{ $soles($comprobante->igv) }}</td>
                        </tr>
                        <tr class="total">
                            <td>Importe total</td>
                            <td class="num">{{ $soles($comprobante->total) }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table class="footer section">
        <tr>
            <td style="width: 130px; padding: 8px;">
                <img src="data:image/svg+xml;base64,{{ $qrBase64 }}" width="110" height="110" alt="Código QR del comprobante">
            </td>
            <td style="padding: 8px;">
                <div class="small muted" style="text-transform: uppercase; letter-spacing: 1px; font-weight: bold;">Hash de integridad (SHA-256)</div>
                <div class="hash">{{ $comprobante->hash }}</div>
                <div class="small muted" style="margin-top: 6px;">
                    El código QR contiene: RUC del emisor, tipo, serie, número, IGV, total, fecha, documento del receptor y hash.
                </div>
                <div class="small muted" style="margin-top: 4px;">
                    Verifica este comprobante en: {{ route('planes.verificarComprobante', ['hash' => $comprobante->hash]) }}
                </div>
            </td>
        </tr>
    </table>

    <p class="leyenda">
        Representación impresa de la {{ mb_strtolower($comprobante->tipoEtiqueta()) }}.
        Comprobante simulado con fines académicos: no tiene validez tributaria ante SUNAT.
    </p>
</body>
</html>
