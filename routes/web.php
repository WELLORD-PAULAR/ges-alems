<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\EnrollmentLookupController;
use App\Http\Controllers\EnrollmentPdfController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')
    ->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('enrollments/{enrollment}/pdf', [EnrollmentPdfController::class, 'download'])
        ->name('enrollments.pdf');
});
/*
|--------------------------------------------------------------------------
| Authentication redirect
|--------------------------------------------------------------------------
|
| Fortify redirects authenticated users to /dashboard.
| This route then sends them to the correct dashboard.
|
*/

Route::get('/dashboard', function (Request $request) {
    /** @var User|null $user */
    $user = $request->user();

    if (! $user) {
        abort(401);
    }

    return redirect(
        $user->role->homePath()
    );
})
    ->middleware('auth')
    ->name('dashboard');

// Convenience fallback for direct /logout visits (the real logout is POST).
Route::get('/logout', function (Request $request) {
    if ($request->user()) {
        auth()->guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    return redirect()->route('home');
});

/*
|--------------------------------------------------------------------------
| Admin routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'role:admin',
])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'admin'])
            ->name('dashboard');

        require __DIR__.'/admin.php';
    });

/*
|--------------------------------------------------------------------------
| Teacher routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'role:teacher',
])
    ->prefix('teacher')
    ->name('teacher.')
    ->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'teacher'])
            ->name('dashboard');

    });

require __DIR__.'/verification.php';
require __DIR__.'/settings.php';

/*
|--------------------------------------------------------------------------
| Public enrollment
|--------------------------------------------------------------------------
*/

Route::get('/enroll', [EnrollmentController::class, 'create'])
    ->name('enrollment.create');

Route::post('/enroll', [EnrollmentController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('enrollment.store');

Route::get('/enroll/success', [EnrollmentController::class, 'success'])
    ->name('enrollment.success');

Route::get('/lookups/{type}', [EnrollmentLookupController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('enrollment.lookups.show');
