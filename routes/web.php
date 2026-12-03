<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EnrollmentPdfController;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('enrollments/{enrollment}/pdf', [EnrollmentPdfController::class, 'download'])
        ->name('enrollments.pdf');
});

require __DIR__.'/settings.php';
