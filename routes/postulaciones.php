<?php

use App\Http\Controllers\Postulacion\PostulacionController;
use Illuminate\Support\Facades\Route;

Route::get('/postulaciones', [PostulacionController::class, 'index'])
    ->name('postulaciones.index');

Route::get('/postulaciones/{requerimiento}', [PostulacionController::class, 'show'])
    ->name('postulaciones.show');

Route::get('/postulaciones/candidatos-externos/{candidato}', [PostulacionController::class, 'verCandidato'])
    ->name('postulaciones.candidato.show');

Route::post('/postulaciones/{requerimiento}/internos/{empleado}/avanzar', [PostulacionController::class, 'avanzarInterno'])
    ->name('postulaciones.internos.avanzar');

Route::post('/postulaciones/{requerimiento}/cv', [PostulacionController::class, 'subirCv'])
    ->middleware('agentes:cv')
    ->name('postulaciones.cv.store');

Route::get('/postulaciones/candidatos/{postulacion}/descargar-cv', [PostulacionController::class, 'descargarCv'])
    ->name('postulaciones.cv.download');

Route::post('/postulaciones/{requerimiento}/linkedin/escanear', [PostulacionController::class, 'escanearLinkedin'])
    ->middleware('agentes:linkedin')
    ->name('postulaciones.linkedin.escanear');

Route::get('/postulaciones/{requerimiento}/linkedin/escaneo', [PostulacionController::class, 'estadoEscaneoLinkedin'])
    ->name('postulaciones.linkedin.estado');

Route::post('/postulaciones/{requerimiento}/linkedin/escaneo/cancelar', [PostulacionController::class, 'cancelarEscaneoLinkedin'])
    ->name('postulaciones.linkedin.cancelar');

Route::match(['post', 'patch'], '/postulaciones/candidatos/{postulacion}/estado', [PostulacionController::class, 'cambiarEstado'])
    ->name('postulaciones.cambiarEstado');

Route::post('/postulaciones/candidatos/{postulacion}/contratar', [PostulacionController::class, 'contratar'])
    ->name('postulaciones.contratar');

Route::post('/postulaciones/{requerimiento}/finalizar', [PostulacionController::class, 'finalizar'])
    ->name('postulaciones.finalizar');

Route::post('/postulaciones/{requerimiento}/acta', [PostulacionController::class, 'generarActa'])
    ->name('postulaciones.acta');
