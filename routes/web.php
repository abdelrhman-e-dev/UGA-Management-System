<?php

use App\Http\Controllers\DirectorExportController;
use App\Http\Controllers\DirectorPortalController;
use App\Http\Controllers\StaffPlayerDirectoryController;
use App\Http\Middleware\EnsureDirectorAuthenticated;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('filament.admin.auth.login');
});

Route::get('/staff/players', [StaffPlayerDirectoryController::class, 'index'])
    ->name('staff.players.index');

Route::prefix('director-report')->name('director.')->group(function (): void {
    Route::get('/login', [DirectorPortalController::class, 'showLogin'])->name('login');
    Route::post('/login', [DirectorPortalController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.attempt');
    Route::post('/logout', [DirectorPortalController::class, 'logout'])->name('logout');
    Route::get('/', [DirectorPortalController::class, 'report'])
        ->middleware(EnsureDirectorAuthenticated::class)
        ->name('report');
    Route::get('/export/pdf', [DirectorExportController::class, 'pdf'])
        ->middleware(EnsureDirectorAuthenticated::class)
        ->name('export.pdf');
    Route::get('/export/excel', [DirectorExportController::class, 'excel'])
        ->middleware(EnsureDirectorAuthenticated::class)
        ->name('export.excel');
});
