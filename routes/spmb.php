<?php

use App\Http\Controllers\Spmb\ApplicantController;
use App\Http\Controllers\Spmb\PublicController;
use App\Http\Controllers\Spmb\PeriodController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::controller(PublicController::class)->prefix('spmb')->name('spmb.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->middleware('throttle:10,10')->name('store');
    Route::get('/selesai', 'done')->name('done');
    Route::get('/status', 'statusForm')->name('status.form');
    Route::post('/status', 'status')->middleware('throttle:10,1')->name('status');
    Route::post('/{registrationNumber}/perbaikan', 'resubmit')->where('registrationNumber', '[A-Za-z0-9-]+')->middleware('throttle:5,1')->name('resubmit');
});

Route::prefix('data/spmb')->name('spmb.admin.')
    ->middleware(['auth', EnsureAccountReady::class, EnsureRole::class.':super-admin,admin-sekolah,operator'])
    ->group(function () {
        Route::controller(PeriodController::class)->prefix('periode')->name('periods.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{period}/edit', 'edit')->whereNumber('period')->name('edit');
            Route::put('/{period}', 'update')->whereNumber('period')->name('update');
            Route::delete('/{period}', 'destroy')->whereNumber('period')->name('destroy');
        });

        Route::controller(ApplicantController::class)->prefix('pendaftar')->name('applicants.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::get('/{applicant}', 'show')->whereNumber('applicant')->name('show');
            Route::put('/{applicant}', 'update')->whereNumber('applicant')->name('update');
            Route::post('/{applicant}/daftar-ulang', 'enroll')->whereNumber('applicant')->name('enroll');
            Route::delete('/{applicant}', 'destroy')->whereNumber('applicant')->name('destroy');
        });
        Route::get('/dokumen/{document}', [PublicController::class, 'document'])->whereNumber('document')->name('documents.show');
    });
