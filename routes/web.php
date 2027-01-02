<?php

use App\Http\Controllers\DirectorExportController;
use App\Http\Controllers\DirectorPortalController;
use App\Http\Controllers\PayrollExportController;
use App\Http\Controllers\PayrollPrintController;
use App\Http\Controllers\StaffPlayerDirectoryController;
use App\Http\Middleware\EnsureAdminPanelAccess;
use App\Http\Middleware\EnsureCurrentMonthSubscriptions;
use App\Http\Middleware\EnsureDirectorAuthenticated;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('filament.admin.auth.login');
});

Route::get('/staff/players', [StaffPlayerDirectoryController::class, 'index'])
    ->name('staff.players.index');
Route::get('/staff/players/create', [StaffPlayerDirectoryController::class, 'create'])
    ->name('staff.players.create');
Route::post('/staff/players', [StaffPlayerDirectoryController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('staff.players.store');
Route::get('/staff/players/{player}/edit', [StaffPlayerDirectoryController::class, 'edit'])
    ->name('staff.players.edit');
Route::put('/staff/players/{player}', [StaffPlayerDirectoryController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('staff.players.update');

Route::middleware(['auth', EnsureAdminPanelAccess::class])->prefix('admin/payrolls')->name('admin.payrolls.')->group(function (): void {
    Route::get('/{payroll}/export/pdf', [PayrollExportController::class, 'payrollPdf'])
        ->name('export.pdf');
    Route::get('/{payroll}/export/excel', [PayrollExportController::class, 'payrollExcel'])
        ->name('export.excel');
    Route::get('/{payroll}/print', [PayrollPrintController::class, 'show'])
        ->name('print');
});

Route::middleware(['auth', EnsureAdminPanelAccess::class])->prefix('admin/staff')->name('admin.staff.')->group(function (): void {
    Route::get('/{staff}/statement/export/pdf', [PayrollExportController::class, 'statementPdf'])
        ->name('statement.export.pdf');
    Route::get('/{staff}/statement/export/excel', [PayrollExportController::class, 'statementExcel'])
        ->name('statement.export.excel');
});

Route::prefix('director-report')->name('director.')->group(function (): void {
    Route::get('/login', [DirectorPortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [DirectorPortalController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
    Route::post('/logout', [DirectorPortalController::class, 'logout'])->name('logout');

    Route::middleware([EnsureDirectorAuthenticated::class, EnsureCurrentMonthSubscriptions::class])->group(function (): void {
        Route::get('/', [DirectorPortalController::class, 'report'])
            ->name('report');
        Route::get('/export/pdf', [DirectorExportController::class, 'pdf'])
            ->name('export.pdf');
        Route::get('/export/excel', [DirectorExportController::class, 'excel'])
            ->name('export.excel');
    });
});
