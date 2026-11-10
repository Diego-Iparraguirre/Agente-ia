<?php

use App\Http\Controllers\Demo\DemoController;
use Illuminate\Support\Facades\Route;

// One-click sign in to the public demo account (landing page "Probar aplicación").
Route::post('/demo', [DemoController::class, 'ingresar'])
    ->middleware(['sitio-venta', 'throttle:10,1'])
    ->name('demo.ingresar');
