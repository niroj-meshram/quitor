<?php

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FailedJobController;
use App\Http\Controllers\JobTestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Quitor Dashboard (queue observability)
|--------------------------------------------------------------------------
*/
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

/*
|--------------------------------------------------------------------------
| Failed jobs (retry / delete via POST only)
|--------------------------------------------------------------------------
*/
Route::get('/failed-jobs', [FailedJobController::class, 'index'])->name('failed-jobs.index');
Route::post('/failed-jobs/retry', [FailedJobController::class, 'retry'])->name('failed-jobs.retry');
Route::post('/failed-jobs/delete', [FailedJobController::class, 'destroy'])->name('failed-jobs.destroy');
Route::post('/failed-jobs/retry-all', [FailedJobController::class, 'retryAll'])->name('failed-jobs.retry-all');
Route::post('/failed-jobs/delete-all', [FailedJobController::class, 'destroyAll'])->name('failed-jobs.destroy-all');

/*
|--------------------------------------------------------------------------
| Registration (queue sends welcome email)
|--------------------------------------------------------------------------
*/
Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);
Route::get('/register/success', [RegisterController::class, 'success'])->name('register.success');

/**
 * Job Testing Routes
 *
 * Routes for dispatching test jobs to simulate queue activity.
 * Used for testing and demonstration purposes.
 */
Route::prefix('api/jobs')->group(function () {
    // Dispatch a SendReportJob
    Route::post('/dispatch-report', [JobTestController::class, 'dispatchReportJob'])
        ->name('jobs.dispatch-report');

    // Dispatch a RandomFailureJob
    Route::post('/dispatch-failure', [JobTestController::class, 'dispatchFailureJob'])
        ->name('jobs.dispatch-failure');

    // Dispatch multiple jobs for bulk testing
    Route::post('/dispatch-bulk', [JobTestController::class, 'dispatchBulk'])
        ->name('jobs.dispatch-bulk');

    // Get queue statistics
    Route::get('/stats', [JobTestController::class, 'queueStats'])
        ->name('jobs.stats');
});
