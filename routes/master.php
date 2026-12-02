<?php

use App\Http\Controllers\Master\ClassroomController;
use App\Http\Controllers\Master\MasterController;
use App\Http\Controllers\Master\StudentController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::prefix('data')->name('master.')
    ->middleware(['auth', EnsureAccountReady::class, EnsureRole::class.':super-admin,admin-sekolah,operator'])
    ->group(function () {
        Route::controller(StudentController::class)->prefix('siswa')->name('students.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/import', 'importForm')->name('import.form');
            Route::post('/import', 'import')->name('import');
            Route::get('/templat', 'template')->name('template');
            Route::get('/export', 'export')->name('export');
            Route::put('/{id}/pulihkan', 'restore')->whereNumber('id')->name('restore');
            Route::get('/{student}', 'show')->whereNumber('student')->name('show');
            Route::get('/{student}/foto', 'photo')->whereNumber('student')->name('photo');
            Route::get('/{student}/edit', 'edit')->whereNumber('student')->name('edit');
            Route::put('/{student}', 'update')->whereNumber('student')->name('update');
            Route::delete('/{student}', 'destroy')->whereNumber('student')->name('destroy');
        });

        Route::controller(ClassroomController::class)->prefix('rombel')->name('classrooms.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/tambah', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{classroom}', 'show')->whereNumber('classroom')->name('show');
            Route::get('/{classroom}/edit', 'edit')->whereNumber('classroom')->name('edit');
            Route::put('/{classroom}', 'update')->whereNumber('classroom')->name('update');
            Route::delete('/{classroom}', 'destroy')->whereNumber('classroom')->name('destroy');
            Route::post('/{classroom}/anggota', 'addMembers')->whereNumber('classroom')->name('members.add');
            Route::put('/{classroom}/anggota', 'moveMembers')->whereNumber('classroom')->name('members.move');
        });

        Route::put('/semester/{semester}/aktif', [MasterController::class, 'activate'])->name('semester.activate');

        Route::controller(MasterController::class)->prefix('{jenis}')
            ->whereIn('jenis', array_keys(config('master')))
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/tambah', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
    });

// Route SPMB (Fase 4).
//require __DIR__.'/spmb.php';
