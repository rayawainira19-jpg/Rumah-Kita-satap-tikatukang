<?php
use App\Http\Controllers\Reports\FinalReportController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::prefix('laporan')->name('reports.')->middleware(['auth', EnsureAccountReady::class, EnsureRole::class.':super-admin,admin-sekolah,kepala-sekolah,operator'])->controller(FinalReportController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/ekspor', 'export')->name('export');
});
