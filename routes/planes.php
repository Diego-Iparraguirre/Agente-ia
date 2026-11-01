<?php

use App\Http\Controllers\Plan\PlanController;
use Illuminate\Support\Facades\Route;

Route::get('/planes', [PlanController::class, 'index'])
    ->name('planes.index');

Route::get('/planes/pagos/{pago}/comprobante', [PlanController::class, 'descargarComprobante'])
    ->name('planes.comprobante');

Route::post('/planes/gratuito', [PlanController::class, 'volverAGratuito'])
    ->name('planes.gratuito');

Route::get('/planes/{plan}/pago', [PlanController::class, 'pago'])
    ->name('planes.pago');

Route::post('/planes/{plan}/pago', [PlanController::class, 'confirmarPago'])
    ->name('planes.pago.confirmar');
