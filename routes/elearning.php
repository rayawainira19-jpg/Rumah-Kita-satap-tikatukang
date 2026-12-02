<?php
use App\Http\Controllers\Elearning\ElearningController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::prefix('elearning')->name('elearning.')->middleware(['auth',EnsureAccountReady::class,EnsureRole::class.':super-admin,admin-sekolah,operator,guru,siswa'])->controller(ElearningController::class)->group(function(){
 Route::get('/','index')->name('index');
 Route::post('/materi','storeMaterial')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,guru')->name('material.store');
 Route::post('/tugas','storeTask')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,guru')->name('task.store');
 Route::post('/tugas/{task}/kumpulkan','submitTask')->middleware(EnsureRole::class.':siswa')->name('task.submit');
 Route::post('/bank-soal','storeQuestion')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,guru')->name('question.store');
 Route::post('/ujian','storeExam')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,guru')->name('exam.store');
 Route::get('/ujian/{exam}/mulai','startExam')->middleware(EnsureRole::class.':siswa')->name('exam.start');
 Route::post('/ujian/{exam}/kumpulkan','submitExam')->middleware(EnsureRole::class.':siswa')->name('exam.submit');
});
