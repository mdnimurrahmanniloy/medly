<?php

use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F7 Visit Records (with the close rule)
    Route::patch('visits/{visit}/close', [VisitController::class, 'close'])->name('visits.close');
    Route::patch('visits/{visit}/reopen', [VisitController::class, 'reopen'])->name('visits.reopen');
    Route::resource('visits', VisitController::class)->except(['show']);
});
