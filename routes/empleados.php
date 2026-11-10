<?php

use App\Http\Controllers\Empleado\EmpleadoController;
use Illuminate\Support\Facades\Route;

Route::get('/empleados', [EmpleadoController::class, 'index'])
    ->name('empleados.index');

Route::get('/empleados/crear', [EmpleadoController::class, 'create'])
    ->name('empleados.create');

Route::post('/empleados', [EmpleadoController::class, 'store'])
    ->name('empleados.store');

Route::get('/empleados/persona/{persona}', [EmpleadoController::class, 'showPersona'])
    ->name('empleados.persona.show');

Route::get('/empleados/{empleado}', [EmpleadoController::class, 'show'])
    ->name('empleados.show');

Route::get('/empleados/{empleado}/editar', [EmpleadoController::class, 'edit'])
    ->name('empleados.edit');

Route::put('/empleados/{empleado}', [EmpleadoController::class, 'update'])
    ->name('empleados.update');

Route::patch('/empleados/{empleado}/deshabilitar', [EmpleadoController::class, 'deshabilitar'])
    ->middleware('sin-demo')
    ->name('empleados.deshabilitar');
