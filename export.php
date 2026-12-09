<?php

use App\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F10 Health Summary Export
    Route::get('export', [ExportController::class, 'create'])->name('export.create');
    Route::post('export', [ExportController::class, 'generate'])->name('export.generate');
});
