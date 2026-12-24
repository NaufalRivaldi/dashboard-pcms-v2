<?php

use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\Reports\ReportEntryController;
use App\Http\Controllers\Reports\ReportPaymentController;
use App\Http\Controllers\Reports\ReportPdfController;
use App\Http\Controllers\Reports\ReportStepController;
use App\Http\Controllers\Reports\ReportUploadController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::resource('reports', ReportController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::get('reports/{report}/pdf', ReportPdfController::class)->name('reports.pdf');
    Route::post('reports/{report}/steps/{step}', ReportStepController::class)->name('reports.step');
    Route::post('reports/{report}/parts/{part}/upload', ReportUploadController::class)->name('reports.parts.upload');
    Route::put('reports/{report}/parts/{part}', ReportEntryController::class)->name('reports.parts.enter');
    Route::resource('reports.payments', ReportPaymentController::class)->only(['index', 'update', 'destroy'])->scoped();
});
