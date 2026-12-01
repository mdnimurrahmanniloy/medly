<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/family.php';
require __DIR__.'/visits.php';
require __DIR__.'/doctors.php';
require __DIR__.'/appointments.php';
require __DIR__.'/medications.php';
require __DIR__.'/documents.php';
require __DIR__.'/audit.php';
require __DIR__.'/measurements.php';
require __DIR__.'/notifications.php';
