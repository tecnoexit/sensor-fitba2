<?php

use App\Http\Controllers\AdminTokenController;
use App\Http\Controllers\Api\IngestaController;
use App\Http\Controllers\Dashboard\AlertasController;
use App\Http\Controllers\Dashboard\DispositivosController;
use App\Http\Controllers\Dashboard\ExteriorController;
use App\Http\Controllers\Dashboard\HistoricoController;
use App\Http\Controllers\Dashboard\ResumenController;
use App\Http\Controllers\Dashboard\SaludController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Ingesta de la sonda
|--------------------------------------------------------------------------
| El firmware apunta a /api_recibir.php (URL configurable en la sonda).
| También existe /api/recibir para pruebas.
*/

Route::post('/api_recibir.php', IngestaController::class)
    ->withoutMiddleware(ValidateCsrfToken::class)
    ->middleware('throttle:120,1')
    ->name('ingesta.legacy');

/*
|--------------------------------------------------------------------------
| Dashboard (sin login por defecto)
|--------------------------------------------------------------------------
*/

Route::get('/', [ResumenController::class, 'index'])->name('resumen');
Route::get('/exterior', [ExteriorController::class, 'index'])->name('exterior.index');
Route::get('/exterior/{dispositivo}/export', [ExteriorController::class, 'export'])->name('exterior.export');
Route::get('/historico', [HistoricoController::class, 'index'])->name('historico');
Route::get('/salud', [SaludController::class, 'index'])->name('salud');

Route::get('/alertas', [AlertasController::class, 'index'])->name('alertas.index');
Route::middleware('admin.token')->group(function () {
    Route::post('/alertas/resolver-todas', [AlertasController::class, 'resolverTodas'])->name('alertas.resolverTodas');
    Route::post('/alertas/{alerta}/resolver', [AlertasController::class, 'resolver'])->name('alertas.resolver');
});

Route::get('/dispositivos', [DispositivosController::class, 'index'])->name('dispositivos.index');

Route::middleware('admin.token')->group(function () {
    Route::get('/dispositivos/crear', [DispositivosController::class, 'create'])->name('dispositivos.create');
    Route::post('/dispositivos', [DispositivosController::class, 'store'])->name('dispositivos.store');
    Route::get('/dispositivos/{dispositivo}/editar', [DispositivosController::class, 'edit'])->name('dispositivos.edit');
    Route::put('/dispositivos/{dispositivo}', [DispositivosController::class, 'update'])->name('dispositivos.update');
    Route::delete('/dispositivos/{dispositivo}', [DispositivosController::class, 'destroy'])->name('dispositivos.destroy');
    Route::post('/dispositivos/{dispositivo}/clave', [DispositivosController::class, 'regenerarClave'])->name('dispositivos.clave');
});

Route::get('/admin', [AdminTokenController::class, 'show'])->name('admin.entrar');
Route::post('/admin', [AdminTokenController::class, 'login'])->name('admin.entrar.post');
Route::post('/admin/salir', [AdminTokenController::class, 'logout'])->name('admin.salir');
