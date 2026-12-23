<?php

use App\Http\Controllers\Master\RegionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('master')->group(function () {
    Route::resource('regions', RegionController::class)->only(['index', 'store', 'update', 'destroy']);
});
