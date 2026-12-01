<?php

use App\Http\Controllers\MeasurementController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F19 Health Measurements
    Route::resource('measurements', MeasurementController::class)->only(['index', 'create', 'store', 'destroy']);
});
