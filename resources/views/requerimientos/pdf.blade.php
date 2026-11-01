@php
    $detalles = $requerimiento->detalles ?? [];
    $tecnicas = $detalles['habilidades_tecnicas'] ?? [];
    $blandas = $detalles['habilidades_blandas'] ?? [];
    $persona = $requerimiento->empleado?->persona;
    $reclutador = trim(($persona?->nombres ?? '').' '.($persona?->apellidos ?? ''));
    $urlVerificacion = route('requerimientos.verificar', ['hash' => $firma->codigo_hash]);
    $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
        ->size(140)
        ->margin(1)
        ->generate($urlVerificacion);
    $qrBase64 = base64_encode($qrSvg);
    $fechaEmision = $firma->fec_firma;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $codigo }} · Requerimiento de personal</title>
    <meta name="author" content="{{ $firma->user?->name ?? config('app.name').' · Gestión de personal' }}">
    <meta name="description" content="Documento oficial del requerimiento {{ $codigo }} con certificación digital SHA-256.">
    <meta name="keywords" content="requerimiento de personal, firma digital, SHA-256, verificación">
    <meta name="dcterms.created" content="{{ $fechaEmision?->toIso8601String() }}">
    <meta name="sha256" content="{{ $firma->hash }}">

    <style>
        @page {
            margin: 28px 32px 30px 32px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            color: #1c1917;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5px;
            line-height: 1.45;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table {
            border-bottom: 2px solid #1c1917;
            margin-bottom: 18px;
            padding-bottom: 10px;
        }

        .header-table td {
            vertical-align: top;
        }

        .brand-table td {
            vertical-align: middle;
        }

        .brand-mark {
            width: 38px;
            height: 38px;
            background-color: #78350f;
            color: #ffffff;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
            line-height: 38px;
        }

        .brand-name {
            font-size: 15px;
            font-weight: bold;
            color: #1c1917;
        }

        .brand-sub {
            font-size: 8px;
            font-weight: bold;
            color: #78716c;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .document-cell {
            text-align: right;
        }

        .label {
            color: #78716c;
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .document-code {
            margin-top: 2px;
            color: #1c1917;
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 12px;
            font-weight: bold;
        }

        .issue-date {
            margin-top: 3px;
            color: #57534e;
            font-size: 7.5px;
        }

        .status-pill {
            display: inline-block;
            margin-top: 5px;
            padding: 3px 7px;
            border: 1px solid #a7f3d0;
            background-color: #ecfdf5;
            color: #065f46;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .title-block {
            border-bottom: 1px solid #e7e5e4;
            margin-bottom: 16px;
            padding-bottom: 14px;
            text-align: center;
        }

        .eyebrow {
            color: #78350f;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        h1 {
            margin: 5px 0 0;
            color: #1c1917;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 0.2px;
        }

        .subtitle {
            margin-top: 4px;
            color: #78716c;
            font-size: 9.5px;
        }

        .section-title {
            margin: 15px 0 7px;
            color: #1c1917;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .section-title .number {
            display: inline-block;
            width: 17px;
            height: 17px;
            margin-right: 5px;
            background-color: #faf7f2;
            color: #78350f;
            font-size: 8px;
            line-height: 17px;
            text-align: center;
        }

        .data-table {
            border: 1px solid #e7e5e4;
            margin-bottom: 4px;
        }

        .data-table th,
        .data-table td {
            border: 1px solid #e7e5e4;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        .data-table th {
            width: 20%;
            background-color: #faf7f2;
            color: #57534e;
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .data-table td {
            color: #1c1917;
            font-size: 9px;
        }

        .skills-layout {
            margin-bottom: 4px;
        }

        .skills-layout > tbody > tr > td {
            width: 50%;
            vertical-align: top;
        }

        .skills-cell {
            padding-right: 8px;
        }

        .skills-cell + .skills-cell {
            padding-right: 0;
            padding-left: 8px;
        }

        .skills-title {
            margin: 0 0 5px;
            color: #57534e;
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .skills-table {
            border: 1px solid #e7e5e4;
        }

        .skills-table td {
            border-bottom: 1px solid #f5f5f4;
            padding: 5px 7px;
            color: #1c1917;
            font-size: 8.5px;
        }

        .skills-table tr:last-child td {
            border-bottom: 0;
        }

        .skill-index {
            width: 20px;
            color: #a8a29e;
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 7.5px;
            text-align: center;
        }

        .empty-skill {
            border: 1px solid #e7e5e4;
            padding: 6px 8px;
            color: #78716c;
            font-size: 8.5px;
        }

        .certification {
            margin-top: 16px;
            border: 1px solid #d6d3d1;
            border-top: 3px solid #047857;
            padding: 11px 12px 10px;
            page-break-inside: avoid;
        }

        .certification-title {
            margin: 0 0 8px;
            color: #065f46;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .cert-layout > tbody > tr > td {
            vertical-align: top;
        }

        .cert-data {
            width: 68%;
            padding-right: 12px;
        }

        .qr-cell {
            width: 32%;
            text-align: center;
        }

        .qr-cell img {
            width: 105px;
            height: 105px;
        }

        .qr-label {
            margin-top: 3px;
            color: #065f46;
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .qr-url {
            margin-top: 2px;
            color: #78716c;
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 6px;
            word-wrap: break-word;
        }

        .audit-table {
            margin-bottom: 7px;
        }

        .audit-table th,
        .audit-table td {
            padding: 2.5px 0;
            text-align: left;
            vertical-align: top;
        }

        .audit-table th {
            width: 23%;
            color: #78716c;
            font-size: 7.5px;
            font-weight: normal;
        }

        .audit-table td {
            color: #1c1917;
            font-size: 8.5px;
            font-weight: bold;
        }

        .hash-box {
            border: 1px solid #e7e5e4;
            background-color: #faf7f2;
            padding: 6px 8px;
        }

        .hash-value {
            margin-top: 3px;
            color: #1c1917;
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 6.8px;
            line-height: 1.35;
            word-wrap: break-word;
        }

        .hash-note {
            margin-top: 4px;
            color: #78716c;
            font-size: 6.8px;
        }

        .legal {
            margin: 9px 0 0;
            color: #78716c;
            font-size: 6.8px;
            line-height: 1.4;
        }

        .signature-table {
            margin-top: 13px;
        }

        .signature-table td {
            vertical-align: bottom;
        }

        .signature-data {
            width: 66%;
            padding-right: 20px;
        }

        .signature-line {
            border-top: 1px solid #1c1917;
            padding-top: 4px;
        }

        .signature-name {
            color: #1c1917;
            font-size: 9px;
            font-weight: bold;
        }

        .signature-role {
            color: #78716c;
            font-size: 7.5px;
        }

        .seal-cell {
            width: 34%;
            text-align: right;
        }

        .seal {
            display: inline-block;
            width: 74px;
            height: 74px;
            border: 2px solid #059669;
            color: #047857;
            font-size: 7px;
            font-weight: bold;
            line-height: 1.3;
            text-align: center;
            text-transform: uppercase;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header-table">
        <table>
            <tr>
                <td style="width: 62%;">
                    <table class="brand-table">
                        <tr>
                            <td style="width: 46px;">
                                <div class="brand-mark">{{ mb_strtoupper(mb_substr(config('app.name'), 0, 1)) }}</div>
                            </td>
                            <td>
                                <div class="brand-name">{{ config('app.name') }}</div>
                                <div class="brand-sub">Gestión de personal</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td class="document-cell" style="width: 38%;">
                    <div class="label">Documento oficial · Folio</div>
                    <div class="document-code">{{ $codigo }}</div>
                    <div class="issue-date">
                        Emitido el {{ $fechaEmision?->format('d/m/Y H:i') ?? '—' }}
                    </div>
                    <div class="status-pill">Firmado digitalmente</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="title-block">
        <div class="eyebrow">Recursos Humanos</div>
        <h1>Requerimiento de personal</h1>
        <div class="subtitle">{{ $requerimiento->titulo }}</div>
    </div>

    <div class="section-title">
        <span class="number">1</span> Datos generales del puesto
    </div>

    <table class="data-table">
        <tr>
            <th>Puesto solicitado</th>
            <td colspan="3">{{ $requerimiento->titulo }}</td>
        </tr>
        <tr>
            <th>Vacantes</th>
            <td>{{ $requerimiento->cantidad_vacantes }}</td>
            <th>Fecha límite</th>
            <td>{{ $requerimiento->fecha_limite?->format('d/m/Y') ?? 'No definida' }}</td>
        </tr>
        <tr>
            <th>Departamento</th>
            <td>{{ $requerimiento->departamento?->nombre_departamento ?? '—' }}</td>
            <th>Modalidad</th>
            <td>{{ $requerimiento->modalidad?->nombre_modalidad ?? '—' }}</td>
        </tr>
        <tr>
            <th>Reclutador responsable</th>
            <td colspan="3">
                {{ $reclutador !== '' ? $reclutador : '—' }}
                @if ($requerimiento->empleado?->rol)
                    · {{ $requerimiento->empleado->rol->nombre_rol }}
                @endif
            </td>
        </tr>
    </table>

    <div class="section-title">
        <span class="number">2</span> Perfil de competencias
    </div>

    <table class="skills-layout">
        <tr>
            <td class="skills-cell">
                <div class="skills-title">Habilidades técnicas</div>

                @if (count($tecnicas))
                    <table class="skills-table">
                        @foreach ($tecnicas as $indice => $habilidad)
                            <tr>
                                <td class="skill-index">{{ $indice + 1 }}</td>
                                <td>{{ $habilidad }}</td>
                            </tr>
                        @endforeach
                    </table>
                @else
                    <div class="empty-skill">No especificadas.</div>
                @endif
            </td>
            <td class="skills-cell">
                <div class="skills-title">Habilidades blandas</div>

                @if (count($blandas))
                    <table class="skills-table">
                        @foreach ($blandas as $indice => $habilidad)
                            <tr>
                                <td class="skill-index">{{ $indice + 1 }}</td>
                                <td>{{ $habilidad }}</td>
                            </tr>
                        @endforeach
                    </table>
                @else
                    <div class="empty-skill">No especificadas.</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="certification">
        <div class="certification-title">3. Certificación digital</div>

        <table class="cert-layout">
            <tr>
                <td class="cert-data">
                    <table class="audit-table">
                        <tr>
                            <th>Firmante</th>
                            <td>{{ $firma->user?->name ?? 'Usuario no disponible' }}</td>
                        </tr>
                        <tr>
                            <th>Correo</th>
                            <td>{{ $firma->user?->email ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Rol</th>
                            <td>{{ $requerimiento->empleado?->rol?->nombre_rol ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>Fecha y hora</th>
                            <td>{{ $fechaEmision?->format('Y-m-d H:i:s') ?? '—' }}</td>
                        </tr>
                        <tr>
                            <th>IP de origen</th>
                            <td>{{ $firma->ip_origen ?? 'No registrada' }}</td>
                        </tr>
                    </table>

                    <div class="hash-box">
                        <div class="label">Hash SHA-256 de integridad</div>
                        <div class="hash-value">{{ $firma->hash }}</div>
                        <div class="hash-note">
                            El hash del archivo PDF se registra en la auditoría del sistema para verificar la integridad física del documento.
                        </div>
                    </div>
                </td>

                <td class="qr-cell">
                    <img src="data:image/svg+xml;base64,{{ $qrBase64 }}" width="105" height="105" alt="Código QR de verificación">
                    <div class="qr-label">Verificación pública</div>
                    <div class="qr-url">{{ $urlVerificacion }}</div>
                </td>
            </tr>
        </table>

        <p class="legal">
            Este documento fue emitido electrónicamente y su integridad puede comprobarse escaneando el código QR
            o accediendo a la URL de verificación. Cualquier alteración de los datos aprobados invalidará la
            certificación. La firma digital fue generada con un hash SHA-256 sobre los datos inmutables del
            requerimiento y los metadatos de auditoría.
        </p>

        <table class="signature-table">
            <tr>
                <td class="signature-data">
                    <div class="signature-line">
                        <div class="signature-name">{{ $firma->user?->name ?? 'Usuario no disponible' }}</div>
                        <div class="signature-role">Firmante autorizado · {{ $fechaEmision?->format('d/m/Y H:i:s') }}</div>
                    </div>
                </td>
                <td class="seal-cell">
                    <div class="seal">Documento<br>firmado<br>digitalmente</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
