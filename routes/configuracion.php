<?php

use App\Http\Controllers\Configuracion\AuditoriaController;
use App\Http\Controllers\Configuracion\CatalogoController;
use App\Http\Controllers\Configuracion\ConfiguracionController;
use App\Http\Controllers\Configuracion\IntegracionController;
use App\Http\Controllers\Configuracion\RetencionController;
use App\Http\Controllers\Configuracion\SeguridadController;
use App\Http\Controllers\Configuracion\UsuarioController;
use App\Http\Controllers\Contacto\ContactoController;
use Illuminate\Support\Facades\Route;

// Option "Datos de la empresa" (default option of Configuración).
Route::get('/configuracion', [ConfiguracionController::class, 'index'])
    ->name('configuracion.index');

Route::put('/configuracion/empresa', [ConfiguracionController::class, 'actualizarEmpresa'])
    ->name('configuracion.empresa.update');

// Option "Usuarios y permisos".
Route::get('/configuracion/usuarios', [UsuarioController::class, 'index'])
    ->name('configuracion.usuarios.index');

Route::patch('/configuracion/usuarios/{usuario}/rol', [UsuarioController::class, 'cambiarRol'])
    ->name('configuracion.usuarios.rol');

Route::patch('/configuracion/usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado'])
    ->name('configuracion.usuarios.estado');

// Option "Auditoría" (read-only).
Route::get('/configuracion/auditoria', [AuditoriaController::class, 'index'])
    ->name('configuracion.auditoria.index');

// Option "Catálogos": departments, work modes and employee roles.
Route::get('/configuracion/catalogos/{tipo?}', [CatalogoController::class, 'index'])
    ->whereIn('tipo', ['departamentos', 'modalidades', 'roles'])
    ->name('configuracion.catalogos.index');

Route::post('/configuracion/catalogos/{tipo}', [CatalogoController::class, 'store'])
    ->whereIn('tipo', ['departamentos', 'modalidades', 'roles'])
    ->name('configuracion.catalogos.store');

Route::patch('/configuracion/catalogos/{tipo}/{id}', [CatalogoController::class, 'update'])
    ->whereIn('tipo', ['departamentos', 'modalidades', 'roles'])
    ->whereNumber('id')
    ->name('configuracion.catalogos.update');

Route::delete('/configuracion/catalogos/{tipo}/{id}', [CatalogoController::class, 'destroy'])
    ->whereIn('tipo', ['departamentos', 'modalidades', 'roles'])
    ->whereNumber('id')
    ->name('configuracion.catalogos.destroy');

// Option "Integraciones de IA" (n8n webhooks).
Route::get('/configuracion/integraciones', [IntegracionController::class, 'index'])
    ->name('configuracion.integraciones.index');

Route::put('/configuracion/integraciones', [IntegracionController::class, 'update'])
    ->name('configuracion.integraciones.update');

Route::post('/configuracion/integraciones/probar', [IntegracionController::class, 'probar'])
    ->name('configuracion.integraciones.probar');

// Option "Retención de datos" (manual purge of external candidates).
Route::get('/configuracion/retencion', [RetencionController::class, 'index'])
    ->name('configuracion.retencion.index');

Route::put('/configuracion/retencion', [RetencionController::class, 'update'])
    ->name('configuracion.retencion.update');

Route::post('/configuracion/retencion/depurar', [RetencionController::class, 'depurar'])
    ->name('configuracion.retencion.depurar');

// Option "Seguridad y sesiones".
Route::get('/configuracion/seguridad', [SeguridadController::class, 'index'])
    ->name('configuracion.seguridad.index');

Route::put('/configuracion/seguridad/duracion', [SeguridadController::class, 'actualizarDuracion'])
    ->name('configuracion.seguridad.duracion');

Route::delete('/configuracion/seguridad/sesiones/{sesion}', [SeguridadController::class, 'cerrarSesion'])
    ->name('configuracion.seguridad.sesiones.cerrar');

Route::post('/configuracion/seguridad/sesiones/cerrar-otras', [SeguridadController::class, 'cerrarOtras'])
    ->name('configuracion.seguridad.sesiones.cerrar-otras');

// Option "Solicitudes de contacto" (sales channel of the landing page).
Route::get('/configuracion/contacto', [ContactoController::class, 'index'])
    ->name('configuracion.contacto.index');

Route::patch('/configuracion/contacto/{solicitud}/atendido', [ContactoController::class, 'marcarAtendido'])
    ->name('configuracion.contacto.atendido');
