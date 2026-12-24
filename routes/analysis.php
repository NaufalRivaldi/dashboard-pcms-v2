<?php

use App\Http\Controllers\Analysis\AnalysisController;
use App\Http\Controllers\Analysis\CompareController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('analysis', AnalysisController::class)->name('analysis.index');
    Route::get('compare', CompareController::class)->name('compare.index');
});
