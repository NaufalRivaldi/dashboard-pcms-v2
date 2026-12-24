<?php

use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(Auth::check() ? 'dashboard' : 'login'))->name('home');

Route::put('locale', LocaleController::class)->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('change-password', ChangePasswordController::class)->name('password.change');
});

require __DIR__.'/settings.php';
require __DIR__.'/master.php';
require __DIR__.'/users.php';
require __DIR__.'/reports.php';
require __DIR__.'/analysis.php';
