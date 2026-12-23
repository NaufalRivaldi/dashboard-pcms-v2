<?php

use App\Http\Controllers\UserAccessController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
    Route::put('users/{user}/access', UserAccessController::class)->name('users.reset-access');
});
