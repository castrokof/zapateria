<?php

use App\Http\Controllers\AbonoController;
use App\Http\Controllers\AjusteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CalendarioController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrdenController;
use App\Http\Controllers\PublicoController;
use Illuminate\Support\Facades\Route;

// Acceso
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Público (enlaces que se envían por WhatsApp)
Route::get('/r/{token}', [PublicoController::class, 'remision'])->name('publico.remision');
Route::get('/r/{token}/calendario', [PublicoController::class, 'google'])->name('publico.google');
Route::get('/r/{token}/entrega.ics', [PublicoController::class, 'ics'])->name('publico.ics');
Route::get('/calendario/feed/{token}.ics', [CalendarioController::class, 'feed'])->name('calendario.feed');

// Aplicación
Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/trabajos', [OrdenController::class, 'index'])->name('ordenes.index');
    Route::get('/trabajos/nuevo', [OrdenController::class, 'create'])->name('ordenes.create');
    Route::post('/trabajos', [OrdenController::class, 'store'])->name('ordenes.store');
    Route::get('/trabajos/{orden}', [OrdenController::class, 'show'])->name('ordenes.show');
    Route::get('/trabajos/{orden}/editar', [OrdenController::class, 'edit'])->name('ordenes.edit');
    Route::put('/trabajos/{orden}', [OrdenController::class, 'update'])->name('ordenes.update');
    Route::patch('/trabajos/{orden}/estado', [OrdenController::class, 'estado'])->name('ordenes.estado');
    Route::delete('/trabajos/{orden}', [OrdenController::class, 'destroy'])->name('ordenes.destroy');
    Route::get('/trabajos/{orden}/imprimir', [OrdenController::class, 'imprimir'])->name('ordenes.imprimir');
    Route::get('/trabajos/{orden}/entrega.ics', [OrdenController::class, 'ics'])->name('ordenes.ics');

    Route::post('/trabajos/{orden}/abonos', [AbonoController::class, 'store'])->name('abonos.store');
    Route::delete('/trabajos/{orden}/abonos/{abono}', [AbonoController::class, 'destroy'])->name('abonos.destroy');

    Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/buscar', [ClienteController::class, 'buscar'])->name('clientes.buscar');
    Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
    Route::get('/clientes/{cliente}/editar', [ClienteController::class, 'edit'])->name('clientes.edit');
    Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');

    Route::get('/calendario', [CalendarioController::class, 'index'])->name('calendario.index');

    Route::get('/ajustes', [AjusteController::class, 'edit'])->name('ajustes.edit');
    Route::put('/ajustes', [AjusteController::class, 'update'])->name('ajustes.update');
    Route::put('/ajustes/password', [AjusteController::class, 'password'])->name('ajustes.password');
    Route::post('/ajustes/usuarios', [AjusteController::class, 'usuario'])->name('ajustes.usuario');
    Route::post('/ajustes/feed', [AjusteController::class, 'regenerarFeed'])->name('ajustes.feed');
});
