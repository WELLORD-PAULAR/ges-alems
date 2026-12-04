<?php

use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Enrollment verification (Slice 4)
|--------------------------------------------------------------------------
|
| Teachers and admins can open the list and edit an enrollment's details.
| Only an admin can change the verification status: the form request enforces
| that, so a teacher cannot do it even by sending the field by hand.
|
*/

Route::middleware(['auth', 'verified', 'role:admin,teacher'])
    ->prefix('verification')
    ->name('verification.')
    ->group(function () {
        Route::get('/', [VerificationController::class, 'index'])->name('index');
        Route::get('{enrollment}/edit', [VerificationController::class, 'edit'])->name('edit');
        Route::put('{enrollment}', [VerificationController::class, 'update'])->name('update');
    });
