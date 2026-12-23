<?php

use App\Http\Controllers\Master\BranchController;
use App\Http\Controllers\Master\EducationLevelController;
use App\Http\Controllers\Master\RegionController;
use App\Http\Controllers\Master\SubjectController;
use App\Http\Controllers\Master\SubRegionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('master')->group(function () {
    Route::resources([
        'branches' => BranchController::class,
        'regions' => RegionController::class,
        'sub-regions' => SubRegionController::class,
        'subjects' => SubjectController::class,
        'education-levels' => EducationLevelController::class,
    ], ['only' => ['index', 'store', 'update', 'destroy']]);
});
