<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CmiController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\IndicadorController;
use App\Http\Controllers\MetricasController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProyectoController;
use App\Http\Controllers\RiesgoController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');
Route::get('/estado', EstadoController::class)->name('estado');
Route::get('/metrics', MetricasController::class)->name('metricas');

Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [AuthController::class, 'formulario'])->name('login');
    Route::post('/ingresar', [AuthController::class, 'entrar'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/salir', [AuthController::class, 'salir'])->name('salir');
    Route::get('/panel', PanelController::class)->name('panel');
    Route::get('/cmi', CmiController::class)->name('cmi');
    Route::get('/cmi/exportar', [CmiController::class, 'exportar'])->name('cmi.exportar');

    Route::middleware('rol:superadmin')->group(function () {
        Route::get('/proyectos/nuevo', [ProyectoController::class, 'crear'])->name('proyectos.crear');
        Route::post('/proyectos', [ProyectoController::class, 'guardar'])->name('proyectos.guardar');
        Route::get('/proyectos/{id}/editar', [ProyectoController::class, 'editar'])->name('proyectos.editar');
        Route::put('/proyectos/{id}', [ProyectoController::class, 'actualizar'])->name('proyectos.actualizar');
        Route::delete('/proyectos/{id}', [ProyectoController::class, 'eliminar'])->name('proyectos.eliminar');

        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'guardar'])->name('usuarios.guardar');
        Route::post('/usuarios/{id}/alternar', [UsuarioController::class, 'alternar'])->name('usuarios.alternar');

        Route::get('/usuarios/{id}/editar', [UsuarioController::class, 'editar'])->name('usuarios.editar');
        Route::put('/usuarios/{id}', [UsuarioController::class, 'actualizar'])->name('usuarios.actualizar');

        Route::post('/proyectos/{id}/fase/avanzar', [ProyectoController::class, 'avanzar'])->name('proyectos.avanzar');
        Route::post('/proyectos/{id}/fase/retroceder', [ProyectoController::class, 'retroceder'])->name('proyectos.retroceder');

        Route::get('/solicitudes', [SolicitudController::class, 'index'])->name('solicitudes.index');
        Route::post('/solicitudes/{id}/aprobar', [SolicitudController::class, 'aprobar'])->name('solicitudes.aprobar');
        Route::post('/solicitudes/{id}/rechazar', [SolicitudController::class, 'rechazar'])->name('solicitudes.rechazar');

        Route::get('/auditoria', AuditoriaController::class)->name('auditoria');
    });

    Route::get('/proyectos', [ProyectoController::class, 'index'])->name('proyectos.index');
    Route::get('/proyectos/{id}', [ProyectoController::class, 'mostrar'])->name('proyectos.mostrar');
    Route::post('/proyectos/{id}/fase/solicitar', [ProyectoController::class, 'solicitarCambioFase'])->name('proyectos.solicitar');
    Route::post('/proyectos/{id}/entregables', [ProyectoController::class, 'agregarEntregable'])->name('entregables.guardar');
    Route::post('/proyectos/{id}/entregables/{entregable}/alternar', [ProyectoController::class, 'alternarEntregable'])->name('entregables.alternar');
    Route::put('/proyectos/{id}/dominios', [ProyectoController::class, 'evaluarDominios'])->name('proyectos.dominios');

    Route::post('/proyectos/{id}/riesgos', [RiesgoController::class, 'guardar'])->name('riesgos.guardar');
    Route::post('/proyectos/{id}/riesgos/{riesgo}/alternar', [RiesgoController::class, 'alternar'])->name('riesgos.alternar');
    Route::delete('/proyectos/{id}/riesgos/{riesgo}', [RiesgoController::class, 'eliminar'])->name('riesgos.eliminar');

    Route::post('/proyectos/{id}/indicadores', [IndicadorController::class, 'guardar'])->name('indicadores.guardar');
    Route::put('/proyectos/{id}/indicadores/{indicador}', [IndicadorController::class, 'actualizar'])->name('indicadores.actualizar');
    Route::delete('/proyectos/{id}/indicadores/{indicador}', [IndicadorController::class, 'eliminar'])->name('indicadores.eliminar');
});
