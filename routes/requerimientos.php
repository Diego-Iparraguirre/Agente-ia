<?php

use App\Http\Controllers\RequerimientoController;
use Illuminate\Support\Facades\Route;

Route::get('/requerimientos', [RequerimientoController::class, 'index'])
    ->name('requerimientos.index');

Route::get('/requerimientos/crear', [RequerimientoController::class, 'create'])
    ->name('requerimientos.create');

Route::post('/requerimientos', [RequerimientoController::class, 'store'])
    ->name('requerimientos.store');

Route::get('/requerimientos/{requerimiento}', [RequerimientoController::class, 'show'])
    ->name('requerimientos.show');

Route::get('/requerimientos/{requerimiento}/editar', [RequerimientoController::class, 'edit'])
    ->name('requerimientos.edit');

Route::put('/requerimientos/{requerimiento}', [RequerimientoController::class, 'update'])
    ->name('requerimientos.update');

Route::delete('/requerimientos/{requerimiento}', [RequerimientoController::class, 'destroy'])
    ->name('requerimientos.destroy');

Route::post('/requerimientos/{requerimiento}/aprobar', [RequerimientoController::class, 'aprobar'])
    ->name('requerimientos.aprobar');

Route::get('/requerimientos/{requerimiento}/descargar-pdf', [RequerimientoController::class, 'descargarPdf'])
    ->name('requerimientos.pdf');
