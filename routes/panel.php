<?php

use App\Http\Controllers\Panel\Auth\LoginController;
use App\Http\Controllers\Panel\ContactoController;
use App\Http\Controllers\Panel\PanelController;
use App\Http\Controllers\Panel\SoporteController;
use App\Http\Controllers\Panel\VisitasController;
use Illuminate\Support\Facades\Route;

// Login page — the controller handles redirect for already-authenticated DT members.
Route::middleware('sitio-venta')->group(function (): void {
    Route::get('/panel', [LoginController::class, 'create'])->name('panel.login');
    Route::post('/panel', [LoginController::class, 'store'])->name('panel.login.store');
});

Route::middleware('sitio-venta')
    ->post('/panel/logout', [LoginController::class, 'destroy'])
    ->name('panel.logout');

// Authenticated panel (Dinamite Team only).
Route::middleware(['sitio-venta', 'es-equipo-dinamite'])
    ->prefix('panel')
    ->name('panel.')
    ->group(function (): void {
        Route::get('/dashboard', [PanelController::class, 'index'])->name('dashboard');

        Route::get('/contacto', [ContactoController::class, 'index'])->name('contacto.index');
        Route::patch('/contacto/{solicitud}/atendido', [ContactoController::class, 'marcarAtendido'])->name('contacto.atendido');

        Route::get('/soporte', [SoporteController::class, 'index'])->name('soporte.index');
        Route::patch('/soporte/{solicitud}/atendido', [SoporteController::class, 'marcarAtendido'])->name('soporte.atendido');

        Route::get('/visitas', [VisitasController::class, 'index'])->name('visitas.index');
    });
