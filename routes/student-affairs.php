<?php

use App\Http\Controllers\StudentAffairs\StudentAffairsController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::prefix('kesiswaan')->name('student-affairs.')
    ->middleware(['auth', EnsureAccountReady::class, EnsureRole::class.':super-admin,admin-sekolah,operator,kepala-sekolah,guru,wali-kelas,guru-bk,pembina-ekskul,siswa'])
    ->controller(StudentAffairsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/bk', 'storeCounseling')->middleware(EnsureRole::class.':guru-bk')->name('counseling.store');
        Route::post('/ekstrakurikuler', 'storeExtracurricular')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('extracurricular.store');
        Route::post('/ekstrakurikuler/{extracurricular}/anggota', 'joinExtracurricular')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,pembina-ekskul')->name('extracurricular.join');
        Route::put('/anggota-ekskul/{member}/keluar', 'leaveExtracurricular')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,pembina-ekskul')->name('extracurricular.leave');
        Route::post('/osis', 'storeOsis')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('osis.store');
        Route::post('/prestasi', 'storeAchievement')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('achievement.store');
        Route::post('/mading', 'storeBulletin')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,guru,pembina-ekskul')->name('bulletin.store');
        Route::put('/mading/{bulletin}/terbitkan', 'publishBulletin')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('bulletin.publish');
    });
