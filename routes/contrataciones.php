<?php

use App\Http\Controllers\Contratacion\ContratacionController;
use Illuminate\Support\Facades\Route;

Route::get('/contrataciones', [ContratacionController::class, 'index'])
    ->name('contrataciones.index');

Route::post('/contrataciones/{postulacion}/liberar', [ContratacionController::class, 'liberar'])
    ->middleware('sin-demo')
    ->name('contrataciones.liberar');

Route::patch('/contrataciones/{postulacion}/fin-contrato', [ContratacionController::class, 'actualizarFin'])
    ->name('contrataciones.actualizarFin');
