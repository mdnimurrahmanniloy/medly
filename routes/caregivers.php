<?php

use App\Http\Controllers\CaregiverController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F5 Caregiver Permission Management
    Route::get('caregivers', [CaregiverController::class, 'index'])->name('caregivers.index');
    Route::post('caregivers', [CaregiverController::class, 'store'])->name('caregivers.store');
    Route::patch('caregivers/{caregiverAccess}', [CaregiverController::class, 'update'])->name('caregivers.update');
    Route::delete('caregivers/{caregiverAccess}', [CaregiverController::class, 'destroy'])->name('caregivers.destroy');
    Route::delete('caregivers/{caregiverAccess}/leave', [CaregiverController::class, 'leave'])->name('caregivers.leave');
});
