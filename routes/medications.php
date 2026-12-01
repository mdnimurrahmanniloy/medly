<?php

use App\Http\Controllers\MedicationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F3 Medication Management
    Route::patch('medications/{medication}/stop', [MedicationController::class, 'stop'])->name('medications.stop');
    Route::resource('medications', MedicationController::class)->except(['show']);
});
