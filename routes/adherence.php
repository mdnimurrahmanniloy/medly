<?php

use App\Http\Controllers\AdherenceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F17 Adherence Tracking
    Route::get('adherence', [AdherenceController::class, 'index'])->name('adherence.index');
});
