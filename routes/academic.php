<?php

use App\Http\Controllers\Academic\AcademicController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::prefix('akademik')->name('academic.')
    ->middleware(['auth', EnsureAccountReady::class, EnsureRole::class.':super-admin,admin-sekolah,operator,kepala-sekolah,guru,wali-kelas'])
    ->controller(AcademicController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/penugasan', 'storeAssignment')->name('assignment.store');
        Route::put('/guru/{teacher}/akun', 'linkTeacherAccount')->whereNumber('teacher')->name('teacher.link');
        Route::post('/jadwal', 'storeSchedule')->name('schedule.store');
        Route::post('/jadwal/{schedule}/pertemuan', 'storeSession')->whereNumber('schedule')->name('session.store');
        Route::post('/pertemuan/{session}/presensi', 'attendance')->whereNumber('session')->name('attendance.store');
        Route::post('/nilai', 'storeGrade')->name('grade.store');
        Route::post('/rapor', 'storeReport')->name('report.store');
        Route::post('/rapor/{report}/setujui', 'approveReport')->whereNumber('report')->name('report.approve');
        Route::post('/rapor/{report}/terbitkan', 'publishReport')->whereNumber('report')->name('report.publish');
        Route::post('/kalender', 'storeEvent')->name('event.store');
    });
