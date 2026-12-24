<?php

use App\Http\Controllers\ReminderController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // F16 Medicine Reminder Scheduling and F17 marking doses
    Route::get('reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('reminders', [ReminderController::class, 'store'])->name('reminders.store');
    Route::post('reminders/run', [ReminderController::class, 'run'])->name('reminders.run');
    Route::post('reminders/{reminder}/log', [ReminderController::class, 'log'])->name('reminders.log');
    Route::delete('reminders/{reminder}', [ReminderController::class, 'destroy'])->name('reminders.destroy');
});
