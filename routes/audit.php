<?php

use App\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F15 Access Audit Log (read only)
    Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
});
