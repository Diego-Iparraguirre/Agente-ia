<?php

use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Inicio\InicioController;
use App\Http\Controllers\Plan\PlanController;
use App\Http\Controllers\Postulacion\PostulacionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RequerimientoController;
use App\Http\Controllers\Soporte\SolicitudSoporteController;
use Illuminate\Support\Facades\Route;

// Public landing page and public lookup of signed documents by code.
Route::get('/', [InicioController::class, 'index'])->name('inicio');
Route::get('/verificar-documento', [InicioController::class, 'verificarDocumento'])->name('inicio.verificar');
Route::post('/verificar-archivo', [InicioController::class, 'verificarArchivo'])
    ->middleware('throttle:10,1')
    ->name('inicio.verificarArchivo');

// Sales channel of the landing page: contact requests and the one-click demo.
require __DIR__.'/contacto.php';
require __DIR__.'/demo.php';

// Internal panel for Dinamite Team.
require __DIR__.'/panel.php';

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Consulta pública de la Política de Privacidad (sin autenticación).
Route::view('/politicas-privacidad', 'legal.privacidad')->name('politicas.privacidad');

// Verificación pública de documentos firmados (sin autenticación).
Route::get('/verificar/{hash}', [RequerimientoController::class, 'verificar'])
    ->name('requerimientos.verificar');

// Verificación pública del acta de cierre de contratación (sin autenticación).
Route::get('/verificar-acta/{hash}', [PostulacionController::class, 'verificarActa'])
    ->name('postulaciones.verificarActa');

// Verificación pública de facturas y boletas electrónicas (sin autenticación).
Route::get('/verificar-comprobante/{hash}', [PlanController::class, 'verificarComprobante'])
    ->name('planes.verificarComprobante');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    require __DIR__.'/requerimientos.php';
    require __DIR__.'/empleados.php';
    require __DIR__.'/postulaciones.php';
    require __DIR__.'/contrataciones.php';
    require __DIR__.'/planes.php';
    require __DIR__.'/configuracion.php';

    Route::get('/soporte', [SolicitudSoporteController::class, 'create'])->name('soporte.create');
    Route::post('/soporte', [SolicitudSoporteController::class, 'store'])->name('soporte.store');
});

// Ruta temporal para validar el sistema de diseño: solo disponible en entorno local.
if (app()->environment('local')) {
    Route::get('/ui-test', function () {
        return view('dev.ui-showcase');
    });
}

require __DIR__.'/auth.php';
