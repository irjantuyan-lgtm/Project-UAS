<?php

use App\Http\Controllers\AditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DestaControllers;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\AdminAuth;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware(AdminAuth::class)->group(function () {
    Route::redirect('/', '/user')->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::resource('user', UserController::class)->except('show');
    Route::resource('kategori', KategoriController::class)->except('show')->parameters(['kategori' => 'kategori']);
    Route::resource('produk', ProdukController::class)->except('show');
});

Route::get('/adit', [AditController::class, 'index'])->name('adit');
Route::get('/desta', [DestaControllers::class, 'index'])->name('desta');

require __DIR__.'/settings.php';
