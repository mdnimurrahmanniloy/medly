<?php

use App\Http\Controllers\MeasurementController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F19 Health Measurements, with the trend chart
    Route::get('measurements/chart', [MeasurementController::class, 'chart'])->name('measurements.chart');
    Route::resource('measurements', MeasurementController::class)->only(['index', 'create', 'store', 'destroy']);
});
