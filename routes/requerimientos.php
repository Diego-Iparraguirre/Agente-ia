<?php

use App\Http\Controllers\RequerimientoController;
use Illuminate\Support\Facades\Route;

Route::get('/requerimientos', [RequerimientoController::class, 'index'])
    ->name('requerimientos.index');

Route::get('/requerimientos/crear', [RequerimientoController::class, 'create'])
    ->name('requerimientos.create');

Route::post('/requerimientos', [RequerimientoController::class, 'store'])
    ->name('requerimientos.store');

// Proxy to the n8n profile assistant (AI agent): keeps the webhook URL server-side.
Route::post('/requerimientos/asistente', [RequerimientoController::class, 'asistente'])
    ->middleware('agentes:asistente')
    ->name('requerimientos.asistente');

Route::get('/requerimientos/{requerimiento}', [RequerimientoController::class, 'show'])
    ->name('requerimientos.show');

Route::get('/requerimientos/{requerimiento}/editar', [RequerimientoController::class, 'edit'])
    ->name('requerimientos.edit');

Route::put('/requerimientos/{requerimiento}', [RequerimientoController::class, 'update'])
    ->name('requerimientos.update');

Route::delete('/requerimientos/{requerimiento}', [RequerimientoController::class, 'destroy'])
    ->middleware('sin-demo')
    ->name('requerimientos.destroy');

Route::post('/requerimientos/{requerimiento}/aprobar', [RequerimientoController::class, 'aprobar'])
    ->name('requerimientos.aprobar');

Route::get('/requerimientos/{requerimiento}/descargar-pdf', [RequerimientoController::class, 'descargarPdf'])
    ->name('requerimientos.pdf');
