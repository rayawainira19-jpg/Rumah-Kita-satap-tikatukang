<?php

use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountRegistrationController;
use App\Http\Controllers\Admin\AccountRegistrationReviewController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::controller(PublicController::class)->group(function () {
    Route::get('/', 'home')->name('beranda');
    Route::get('/profil', 'profile')->name('profil');

    foreach (['berita', 'pengumuman'] as $type) {
        Route::get("/$type", 'posts')->defaults('type', $type)->name("$type.index");
        Route::get("/$type/{slug}", 'post')->defaults('type', $type)->name("$type.show");
    }

    Route::get('/agenda', 'events')->name('agenda.index');
    Route::get('/agenda/{event}', 'event')->name('agenda.show');
    Route::get('/galeri', 'gallery')->name('galeri');
    Route::get('/prestasi', 'achievements')->name('prestasi');
    Route::get('/guru', 'teachers')->name('guru');
    Route::get('/kontak', 'contact')->name('kontak');
    Route::post('/kontak', 'sendMessage')->middleware('throttle:5,1')->name('kontak.kirim');
});

Route::middleware('guest')->group(function () {
    Route::get('/daftar-akun', [AccountRegistrationController::class, 'create'])->name('register');
    Route::post('/daftar-akun', [AccountRegistrationController::class, 'store'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware(EnsureAccountReady::class)->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        foreach (array_keys(config('rumahkita.roles')) as $role) {
            Route::get("/dashboard/$role", [DashboardController::class, 'show'])
                ->middleware(EnsureRole::class.':'.$role)
                ->defaults('role', $role)
                ->name("dashboard.$role");
        }

        Route::prefix('admin')->name('admin.')
            ->middleware(EnsureRole::class.':super-admin,admin-sekolah')
            ->group(function () {
                Route::get('/pengajuan-akun', [AccountRegistrationReviewController::class, 'index'])->name('registrations.index');
                Route::post('/pengajuan-akun/{registration}/setujui', [AccountRegistrationReviewController::class, 'approve'])->whereNumber('registration')->name('registrations.approve');
                Route::post('/pengajuan-akun/{registration}/tolak', [AccountRegistrationReviewController::class, 'reject'])->whereNumber('registration')->name('registrations.reject');

                Route::get('/pengguna', [UserManagementController::class, 'index'])->name('users.index');
                Route::get('/pengguna/tambah', [UserManagementController::class, 'create'])->name('users.create');
                Route::post('/pengguna', [UserManagementController::class, 'store'])->name('users.store');
                Route::get('/pengguna/{user}/edit', [UserManagementController::class, 'edit'])->whereNumber('user')->name('users.edit');
                Route::put('/pengguna/{user}', [UserManagementController::class, 'update'])->whereNumber('user')->name('users.update');
                Route::patch('/pengguna/{user}/status', [UserManagementController::class, 'toggleActive'])->whereNumber('user')->name('users.toggle-active');
                Route::post('/pengguna/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->whereNumber('user')->name('users.reset-password');

                Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
                Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

                Route::get('/pesan', [MessageController::class, 'index'])->name('messages.index');
                Route::put('/pesan/{message}', [MessageController::class, 'read'])->name('messages.read');
                Route::delete('/pesan/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

                Route::prefix('konten/{jenis}')->name('content.')
                    ->whereIn('jenis', array_keys(config('konten')))
                    ->controller(ContentController::class)
                    ->group(function () {
                        Route::get('/', 'index')->name('index');
                        Route::get('/tambah', 'create')->name('create');
                        Route::post('/', 'store')->name('store');
                        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
                    });
            });
    });
});

require __DIR__.'/spmb.php';

require __DIR__.'/master.php';

require __DIR__.'/academic.php';
require __DIR__.'/elearning.php';
require __DIR__.'/student-affairs.php';
require __DIR__.'/final-reports.php';
