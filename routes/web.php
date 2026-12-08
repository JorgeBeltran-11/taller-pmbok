<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CmiController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\IndicadorController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProyectoController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');
Route::get('/estado', EstadoController::class)->name('estado');

Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [AuthController::class, 'formulario'])->name('login');
    Route::post('/ingresar', [AuthController::class, 'entrar'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/salir', [AuthController::class, 'salir'])->name('salir');
    Route::get('/panel', PanelController::class)->name('panel');
    Route::get('/cmi', CmiController::class)->name('cmi');

    Route::middleware('rol:superadmin')->group(function () {
        Route::get('/proyectos/nuevo', [ProyectoController::class, 'crear'])->name('proyectos.crear');
        Route::post('/proyectos', [ProyectoController::class, 'guardar'])->name('proyectos.guardar');
        Route::get('/proyectos/{id}/editar', [ProyectoController::class, 'editar'])->name('proyectos.editar');
        Route::put('/proyectos/{id}', [ProyectoController::class, 'actualizar'])->name('proyectos.actualizar');
        Route::delete('/proyectos/{id}', [ProyectoController::class, 'eliminar'])->name('proyectos.eliminar');

        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'guardar'])->name('usuarios.guardar');
        Route::post('/usuarios/{id}/alternar', [UsuarioController::class, 'alternar'])->name('usuarios.alternar');

        Route::get('/auditoria', AuditoriaController::class)->name('auditoria');
    });

    Route::get('/proyectos', [ProyectoController::class, 'index'])->name('proyectos.index');
    Route::get('/proyectos/{id}', [ProyectoController::class, 'mostrar'])->name('proyectos.mostrar');
    Route::post('/proyectos/{id}/fase/avanzar', [ProyectoController::class, 'avanzar'])->name('proyectos.avanzar');
    Route::post('/proyectos/{id}/fase/retroceder', [ProyectoController::class, 'retroceder'])->name('proyectos.retroceder');
    Route::put('/proyectos/{id}/dominios', [ProyectoController::class, 'evaluarDominios'])->name('proyectos.dominios');

    Route::post('/proyectos/{id}/indicadores', [IndicadorController::class, 'guardar'])->name('indicadores.guardar');
    Route::put('/proyectos/{id}/indicadores/{indicador}', [IndicadorController::class, 'actualizar'])->name('indicadores.actualizar');
    Route::delete('/proyectos/{id}/indicadores/{indicador}', [IndicadorController::class, 'eliminar'])->name('indicadores.eliminar');
});
