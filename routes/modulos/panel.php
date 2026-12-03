<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IngresoController;
use Illuminate\Support\Facades\Route;

Route::get('/panel', [DashboardController::class, 'index'])->name('panel');

// Editar solo el ingreso base desde la KPI del dashboard
Route::put('/panel/ingreso-base', [DashboardController::class, 'actualizarIngresoBase'])
    ->name('panel.ingreso-base.update');

// Ingresos adicionales
Route::post('/panel/ingresos', [IngresoController::class, 'store'])
    ->name('ingresos.store');

Route::put('/panel/ingresos/{ingreso}', [IngresoController::class, 'update'])
    ->name('ingresos.update');

Route::delete('/panel/ingresos/{ingreso}', [IngresoController::class, 'destroy'])
    ->name('ingresos.destroy');

// Historial de ingresos adicionales
Route::get('/panel/ingresos', [IngresoController::class, 'index'])
    ->name('ingresos.index');