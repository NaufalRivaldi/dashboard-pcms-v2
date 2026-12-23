<?php

use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Reports\ReportUploadController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::resource('reports', ReportController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::post('reports/{report}/parts/{part}/upload', ReportUploadController::class)->name('reports.parts.upload');
});
