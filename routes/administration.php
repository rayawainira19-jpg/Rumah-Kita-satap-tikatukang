<?php
use App\Http\Controllers\Administration\AdministrationController;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::prefix('administrasi')->name('administration.')->middleware(['auth',EnsureAccountReady::class,EnsureRole::class.':super-admin,admin-sekolah,operator,kepala-sekolah,pustakawan,siswa'])->controller(AdministrationController::class)->group(function(){
 Route::get('/','index')->name('index');
 Route::post('/buku','storeBook')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,pustakawan')->name('book.store');
 Route::post('/peminjaman','loanBook')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,pustakawan')->name('loan.store');
 Route::put('/peminjaman/{loan}/pengembalian','returnBook')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator,pustakawan')->name('loan.return');
 Route::post('/inventaris','storeInventory')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('inventory.store');
 Route::put('/inventaris/{item}','updateInventory')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('inventory.update');
 Route::post('/dokumen','storeDocument')->middleware(EnsureRole::class.':super-admin,admin-sekolah,operator')->name('document.store');
 Route::get('/dokumen/{document}/unduh','downloadDocument')->name('document.download');
});
