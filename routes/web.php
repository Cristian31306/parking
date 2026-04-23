<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\CashShiftController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RateController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Redirección principal: Si está logueado al dashboard, si no al login
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Rutas Autenticadas
Route::middleware(['auth', 'verified'])->group(function () {
    
    // --- OPERACIÓN (Cualquier usuario autenticado) ---
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::group(['prefix' => 'tickets', 'as' => 'tickets.'], function () {
        Route::get('/entry', [TicketController::class, 'entry'])->name('entry');
        Route::post('/store', [TicketController::class, 'store'])->name('store');
        Route::get('/exit', [TicketController::class, 'exit'])->name('exit');
        Route::get('/search', [TicketController::class, 'search'])->name('search');
        Route::post('/{ticket}/pay', [TicketController::class, 'pay'])->middleware('shift_open')->name('pay');
    });

    Route::group(['prefix' => 'shifts', 'as' => 'shifts.'], function () {
        Route::get('/', [CashShiftController::class, 'index'])->name('index');
        Route::post('/open', [CashShiftController::class, 'open'])->name('open');
        Route::post('/close', [CashShiftController::class, 'close'])->name('close');
        Route::get('/{cashShift}', [CashShiftController::class, 'show'])->name('show');
    });

    Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
    Route::post('/memberships', [MembershipController::class, 'store'])->middleware('shift_open')->name('memberships.store');
    Route::delete('/memberships/{membership}', [MembershipController::class, 'destroy'])->name('memberships.destroy');

    Route::get('/vehicles/check/{plate}', [VehicleController::class, 'check'])->name('vehicles.check');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // --- ADMINISTRACIÓN (Solo Administradores) ---
    Route::middleware(['admin'])->group(function () {
        // Historial y Anulación de Tickets
        Route::get('/tickets/history', [TicketController::class, 'history'])->name('tickets.history');
        Route::post('/tickets/{ticket}/annul', [TicketController::class, 'annul'])->name('tickets.annul');

        // Historial de Turnos
        Route::get('/shifts/history', [CashShiftController::class, 'history'])->name('shifts.history');

        // Gestión de Tarifas
        Route::post('rates/bulk', [RateController::class, 'storeBulk'])->name('rates.store_bulk');
        Route::delete('rates/category/{vehicle_type}', [RateController::class, 'destroyCategory'])->name('rates.destroy_category');
        Route::resource('rates', RateController::class);

        // Gestión de Usuarios
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

        // Configuración General
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

        // Reportes
        Route::get('/reports', [App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-excel', [App\Http\Controllers\ReportController::class, 'exportExcel'])->name('reports.excel');
        Route::get('/reports/export-pdf', [App\Http\Controllers\ReportController::class, 'exportPdf'])->name('reports.pdf');

        // Auditoría
        Route::get('/audits', [App\Http\Controllers\AuditController::class, 'index'])->name('audits.index');
    });
});

require __DIR__.'/auth.php';
