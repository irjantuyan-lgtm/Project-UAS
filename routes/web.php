<?php

use App\Http\Controllers\DestaControllers;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::view('dashboard', 'dashboard')->name('dashboard');
    });
    
Route::get('/desta', [DestaControllers::class, 'index'])->name('desta');
Route::get('/desta', [DestaControllers::class, 'index'])->name('desta');

require __DIR__.'/settings.php';
