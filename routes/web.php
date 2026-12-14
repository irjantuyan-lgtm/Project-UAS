<?php

use App\Http\Controllers\DestaControllers;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/desta')->name('home');
Route::view('/adit', 'AditView')->name('adit');
Route::get('/desta', [DestaControllers::class, 'index'])->name('desta');

require __DIR__.'/settings.php';
