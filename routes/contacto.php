<?php

use App\Http\Controllers\Contacto\ContactoController;
use Illuminate\Support\Facades\Route;

// Public contact form of the landing page ("Contáctanos").
Route::post('/contacto', [ContactoController::class, 'store'])
    ->middleware(['sitio-venta', 'throttle:5,1'])
    ->name('contacto.store');
