<?php

use App\Http\Controllers\TimelineController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F8 Health Timeline
    Route::get('timeline', [TimelineController::class, 'index'])->name('timeline.index');
});
