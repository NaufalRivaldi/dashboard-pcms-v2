<?php

use App\Http\Controllers\Analysis\AnalysisController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('analysis', AnalysisController::class)->name('analysis.index');
});
