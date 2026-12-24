<?php

use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicShareController;
use App\Http\Controllers\ShareSessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F11 and F12: sessions, and the choice of what to share
    Route::get('sharing', [ShareSessionController::class, 'index'])->name('sharing.index');
    Route::get('sharing/create', [ShareSessionController::class, 'create'])->name('sharing.create');
    Route::post('sharing', [ShareSessionController::class, 'store'])->name('sharing.store');
    Route::get('sharing/{shareSession}', [ShareSessionController::class, 'show'])->name('sharing.show');
    Route::get('sharing/{shareSession}/records', [ShareSessionController::class, 'records'])->name('sharing.records');
    Route::put('sharing/{shareSession}/records', [ShareSessionController::class, 'saveRecords'])->name('sharing.saveRecords');
    Route::patch('sharing/{shareSession}/revoke', [ShareSessionController::class, 'revoke'])->name('sharing.revoke');

    // F13: the verified doctor's read-only view (logging in is required)
    Route::get('share/{token}/open', [PortalController::class, 'open'])->name('share.open');
    Route::get('share/{token}/documents/{document}', [PortalController::class, 'document'])->name('share.document');
});

// Public: whoever holds the link can see if the session is still valid.
// The throttle slows down anyone trying to guess tokens.
Route::get('share/{token}', [PublicShareController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('share.public');
