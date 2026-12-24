<?php

use App\Http\Controllers\TestRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F9 Pending Test Report Tracker
    Route::get('test-reports', [TestRequestController::class, 'index'])->name('tests.index');
    Route::get('test-reports/create', [TestRequestController::class, 'create'])->name('tests.create');
    Route::post('test-reports', [TestRequestController::class, 'store'])->name('tests.store');
    Route::get('test-reports/{testRequest}/receive', [TestRequestController::class, 'receive'])->name('tests.receive');
    Route::patch('test-reports/{testRequest}/received', [TestRequestController::class, 'markReceived'])->name('tests.markReceived');
    Route::patch('test-reports/{testRequest}/dismiss', [TestRequestController::class, 'dismiss'])->name('tests.dismiss');
    Route::delete('test-reports/{testRequest}', [TestRequestController::class, 'destroy'])->name('tests.destroy');
});
