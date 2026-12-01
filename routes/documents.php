<?php

use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F6 Medical Document Management
    Route::get('documents/{document}/view', [DocumentController::class, 'view'])->name('documents.view');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::resource('documents', DocumentController::class)->except(['show']);
});
