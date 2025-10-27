<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\GradingController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::prefix('v1')->group(function () {
    // Authentication routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // Course routes
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/courses', [CourseController::class, 'index']);
        Route::post('/courses', [CourseController::class, 'store'])
            ->middleware('can:create,App\Models\Course');

        // Enrollment routes
        Route::post('/courses/{course}/enroll', [EnrollmentController::class, 'enroll'])
            ->middleware('can:enroll,course');

        // Assignment routes
        Route::post('/courses/{course}/assignments', [AssignmentController::class, 'store'])
            ->middleware('can:createAssignment,course');

        Route::get('/assignments/{assignment}/submissions', [AssignmentController::class, 'submissions'])
            ->middleware('can:view-submissions,assignment');

        // Submission routes
        Route::post('/assignments/{assignment}/submissions', [SubmissionController::class, 'store'])
            ->middleware('can:submit-assignment,assignment');

        // Grading routes
        Route::post('/submissions/{submission}/grade', [GradingController::class, 'store'])
            ->middleware('can:grade-submission,submission');
    });
});