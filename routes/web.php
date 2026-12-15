<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminLoginController;
use App\Http\Controllers\DonacionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RifaCompraController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('inicio');
Route::get('/rifas', [RifaCompraController::class, 'create'])->name('rifas.create');
Route::post('/rifas', [RifaCompraController::class, 'store'])->name('rifas.store');
Route::get('/gracias', [RifaCompraController::class, 'gracias'])->name('rifas.gracias');
Route::get('/donar', [DonacionController::class, 'create'])->name('donaciones.create');
Route::post('/donaciones', [DonacionController::class, 'store'])->name('donaciones.store');
Route::get('/donacion-gracias', [DonacionController::class, 'gracias'])->name('donaciones.gracias');

Route::get('/admin/login', [AdminLoginController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AdminLoginController::class, 'authenticate'])
    ->middleware('throttle:5,1')
    ->name('admin.login.authenticate');

Route::middleware('admin.auth')->group(function (): void {
    Route::post('/admin/logout', [AdminLoginController::class, 'logout'])->name('admin.logout');
    Route::get('/admin', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/donaciones/{donacion}/comprobante', [AdminDashboardController::class, 'comprobanteDonacion'])
        ->middleware('signed')
        ->name('admin.donaciones.comprobante');
    Route::post('/admin/donaciones/{donacion}/aprobar', [AdminDashboardController::class, 'aprobarDonacion'])
        ->name('admin.donaciones.aprobar');
    Route::post('/admin/donaciones/{donacion}/rechazar', [AdminDashboardController::class, 'rechazarDonacion'])
        ->name('admin.donaciones.rechazar');
    Route::get('/admin/{rifa}/comprobante', [AdminDashboardController::class, 'comprobante'])
        ->middleware('signed')
        ->name('admin.rifas.comprobante');
    Route::post('/admin/{rifa}/aprobar', [AdminDashboardController::class, 'aprobar'])
        ->name('admin.rifas.aprobar');
    Route::post('/admin/{rifa}/rechazar', [AdminDashboardController::class, 'rechazar'])
        ->name('admin.rifas.rechazar');
    Route::post('/admin/{rifa}/reenviar-correo', [AdminDashboardController::class, 'reenviarCorreo'])
        ->name('admin.rifas.reenviar-correo');
    Route::post('/admin/integridad/{rifa}/reenviar-correo', [AdminDashboardController::class, 'reenviarCorreoIntegridad'])
        ->name('admin.rifas-integridad.reenviar-correo');
    Route::post('/admin/anunciar-sorteo', [AdminDashboardController::class, 'anunciarSorteo'])
        ->name('admin.rifas.anunciar-sorteo');
});
