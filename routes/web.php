<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RequerimientoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Consulta pública de la Política de Privacidad (sin autenticación).
Route::view('/politicas-privacidad', 'legal.privacidad')->name('politicas.privacidad');

// Verificación pública de documentos firmados (sin autenticación).
Route::get('/verificar/{hash}', [RequerimientoController::class, 'verificar'])
    ->name('requerimientos.verificar');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    require __DIR__.'/requerimientos.php';
    require __DIR__.'/empleados.php';
});

// Ruta temporal para validar el sistema de diseño (eliminar en producción).
Route::get('/ui-test', function () {
    return view('dev.ui-showcase');
});

require __DIR__.'/auth.php';
