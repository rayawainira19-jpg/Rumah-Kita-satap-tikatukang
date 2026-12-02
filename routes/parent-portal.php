<?php
use App\Http\Controllers\ParentPortal\ParentPortalController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::prefix('portal-orang-tua')->name('parent-portal.')->middleware(['auth', EnsureAccountReady::class, EnsureRole::class.':orang-tua,super-admin,admin-sekolah,operator,kepala-sekolah'])->controller(ParentPortalController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/tautkan-anak', 'linkChild')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('child.link');
    Route::delete('/tautkan-anak/{parent}/{student}', 'unlinkChild')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('child.unlink');
    Route::post('/pesan', 'startConversation')->middleware(EnsureRole::class.':orang-tua')->name('conversation.store');
    Route::get('/pesan/{conversation}', 'showConversation')->whereNumber('conversation')->name('conversation.show');
    Route::post('/pesan/{conversation}', 'reply')->whereNumber('conversation')->name('conversation.reply');
});
