<?php

use App\Http\Controllers\VaccinationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F4 Vaccination Tracker
    Route::get('vaccinations', [VaccinationController::class, 'index'])->name('vaccinations.index');
    Route::post('vaccinations', [VaccinationController::class, 'store'])->name('vaccinations.store');
    Route::delete('vaccinations/{vaccinationRecord}', [VaccinationController::class, 'destroy'])->name('vaccinations.destroy');
});
