<?php

use App\Http\Controllers\Configuracion\ConfiguracionController;
use Illuminate\Support\Facades\Route;

Route::get('/configuracion', [ConfiguracionController::class, 'index'])
    ->name('configuracion.index');

Route::put('/configuracion/empresa', [ConfiguracionController::class, 'actualizarEmpresa'])
    ->name('configuracion.empresa.update');
