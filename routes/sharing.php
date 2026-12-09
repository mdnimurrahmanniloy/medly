<?php

use App\Http\Controllers\PublicShareController;
use App\Http\Controllers\ShareSessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F11 Temporary QR Sharing Session
    Route::get('sharing', [ShareSessionController::class, 'index'])->name('sharing.index');
    Route::get('sharing/create', [ShareSessionController::class, 'create'])->name('sharing.create');
    Route::post('sharing', [ShareSessionController::class, 'store'])->name('sharing.store');
    Route::get('sharing/{shareSession}', [ShareSessionController::class, 'show'])->name('sharing.show');
    Route::patch('sharing/{shareSession}/revoke', [ShareSessionController::class, 'revoke'])->name('sharing.revoke');
});

// Public: whoever holds the link can see if the session is still valid.
// The throttle slows down anyone trying to guess tokens.
Route::get('share/{token}', [PublicShareController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('share.public');
