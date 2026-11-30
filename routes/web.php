<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\RifaCompraController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RifaCompraController::class, 'create'])->name('rifas.create');
Route::post('/rifas', [RifaCompraController::class, 'store'])->name('rifas.store');
Route::get('/gracias', [RifaCompraController::class, 'gracias'])->name('rifas.gracias');

Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
Route::get('/admin/{rifa}/comprobante', [AdminDashboardController::class, 'comprobante'])
    ->middleware('signed')
    ->name('admin.rifas.comprobante');
Route::post('/admin/{rifa}/aprobar', [AdminDashboardController::class, 'aprobar'])
    ->name('admin.rifas.aprobar');
Route::post('/admin/{rifa}/rechazar', [AdminDashboardController::class, 'rechazar'])
    ->name('admin.rifas.rechazar');
Route::post('/admin/{rifa}/reenviar-correo', [AdminDashboardController::class, 'reenviarCorreo'])
    ->name('admin.rifas.reenviar-correo');
