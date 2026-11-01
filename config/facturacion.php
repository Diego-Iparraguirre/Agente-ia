<?php

/*
|--------------------------------------------------------------------------
| Electronic receipts (simulated, academic prototype)
|--------------------------------------------------------------------------
|
| Issuer data printed on every receipt, IGV rate and document series.
| Plan prices already include IGV.
|
*/

return [
    'emisor' => [
        'razon_social' => 'Dinamite Team S.A.C.',
        'ruc' => '20601234567',
        'direccion' => 'Psj. Pelícanos 333, Barrio Shancayán, Huaraz, Áncash, Perú',
        'correo' => 'dinamiteam@gmail.com',
    ],

    'igv' => 0.18,

    'moneda' => 'PEN',

    'series' => [
        'factura' => 'F001',
        'boleta' => 'B001',
    ],
];
