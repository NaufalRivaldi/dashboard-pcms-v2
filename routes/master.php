<?php

use App\Http\Controllers\Master\BranchController;
use App\Http\Controllers\Master\EducationLevelController;
use App\Http\Controllers\Master\RegionController;
use App\Http\Controllers\Master\SubjectController;
use App\Http\Controllers\Master\SubRegionController;
use App\Http\Controllers\RecordStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('master')->group(function () {
    Route::resources([
        'branches' => BranchController::class,
        'regions' => RegionController::class,
        'sub-regions' => SubRegionController::class,
        'subjects' => SubjectController::class,
        'education-levels' => EducationLevelController::class,
    ], ['only' => ['index', 'store', 'update', 'destroy']]);

    Route::controller(RecordStatusController::class)->group(function () {
        Route::put('branches/{branch}/status', 'branch')->name('branches.status');
        Route::put('regions/{region}/status', 'region')->name('regions.status');
        Route::put('sub-regions/{sub_region}/status', 'subRegion')->name('sub-regions.status');
        Route::put('subjects/{subject}/status', 'subject')->name('subjects.status');
    });
});
