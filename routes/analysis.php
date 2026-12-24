<?php

use App\Http\Controllers\Analysis\AnalysisController;
use App\Http\Controllers\Analysis\CompareController;
use App\Http\Controllers\Analysis\MissingReportController;
use App\Http\Controllers\Analysis\RankingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('analysis', AnalysisController::class)->name('analysis.index');
    Route::get('compare', CompareController::class)->name('compare.index');
    Route::get('rankings', RankingController::class)->name('rankings.index');
    Route::get('missing-reports', MissingReportController::class)->name('missing-reports.index');
});
