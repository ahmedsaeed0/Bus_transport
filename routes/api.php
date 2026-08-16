<?php

use App\Http\Controllers\Api\V1\Admin\ReportController;
use App\Http\Controllers\Api\V1\Admin\StudentAdminController;
use App\Http\Controllers\Api\V1\Driver\DriverAuthController;
use App\Http\Controllers\Api\V1\Driver\DriverDashboardController;
use App\Http\Controllers\Api\V1\Driver\DriverTripController;
use App\Http\Controllers\Api\V1\Driver\DriverTripRunController;
use App\Http\Controllers\Api\V1\Finance\PaymentController;
use App\Http\Controllers\Api\V1\Management\DriverController;
use App\Http\Controllers\Api\V1\Management\StudentAssignmentController;
use App\Http\Controllers\Api\V1\Management\VehicleController;
use App\Http\Controllers\Api\V1\ReferenceData\AreaController;
use App\Http\Controllers\Api\V1\ReferenceData\UniversityBranchController;
use App\Http\Controllers\Api\V1\ReferenceData\UniversityController;
use App\Http\Controllers\Api\V1\StudentAuthController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\Trips\TripStatusController;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/universities', [UniversityController::class, 'index']);
    Route::get('/branches', [UniversityBranchController::class, 'index']);
    Route::get('/areas', [AreaController::class, 'index']);

    Route::prefix('student')->group(function () {
        Route::post('/auth/request-otp', [StudentAuthController::class, 'requestOtp']);
        Route::post('/auth/verify-otp', [StudentAuthController::class, 'verifyOtp']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/auth/logout', [StudentAuthController::class, 'logout']);
            Route::get('/me', [StudentController::class, 'show']);
            Route::post('/application', [StudentController::class, 'store']);
            Route::post('/application/submit', [StudentController::class, 'submit']);
        });
    });

    Route::prefix('driver')->group(function () {
        Route::post('/auth/request-otp', [DriverAuthController::class, 'requestOtp']);
        Route::post('/auth/verify-otp', [DriverAuthController::class, 'verifyOtp']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/auth/logout', [DriverAuthController::class, 'logout']);
            Route::get('/me', [DriverDashboardController::class, 'me']);
            Route::get('/vehicle', [DriverDashboardController::class, 'vehicle']);
            Route::get('/students', [DriverDashboardController::class, 'students']);
            Route::get('/students/nearest', [DriverDashboardController::class, 'nearest']);
            Route::get('/trips', [DriverDashboardController::class, 'trips']);
            Route::get('/trips/available', [DriverTripRunController::class, 'available']);
            Route::post('/trips/start', [DriverTripRunController::class, 'start']);
            Route::post('/students/{student}/picked-up', fn (DriverTripController $controller, Request $request, Student $student) => $controller->mark($request, $student, 'picked-up'));
            Route::post('/students/{student}/arrived-at-university', fn (DriverTripController $controller, Request $request, Student $student) => $controller->mark($request, $student, 'arrived-at-university'));
            Route::post('/students/{student}/picked-up-from-university', fn (DriverTripController $controller, Request $request, Student $student) => $controller->mark($request, $student, 'picked-up-from-university'));
            Route::post('/students/{student}/dropped-off-home', fn (DriverTripController $controller, Request $request, Student $student) => $controller->mark($request, $student, 'dropped-off-home'));
            Route::post('/students/{student}/absent', fn (DriverTripController $controller, Request $request, Student $student) => $controller->mark($request, $student, 'absent'));
            Route::post('/students/{student}/not-found', fn (DriverTripController $controller, Request $request, Student $student) => $controller->mark($request, $student, 'not-found'));
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/universities', [UniversityController::class, 'store'])->middleware('permission:manage_universities');
        Route::post('/branches', [UniversityBranchController::class, 'store'])->middleware('permission:manage_universities');
        Route::post('/areas', [AreaController::class, 'store'])->middleware('permission:manage_areas');

        Route::get('/drivers', [DriverController::class, 'index'])->middleware('permission:manage_drivers');
        Route::post('/drivers', [DriverController::class, 'store'])->middleware('permission:manage_drivers');
        Route::get('/vehicles', [VehicleController::class, 'index'])->middleware('permission:manage_vehicles');
        Route::post('/vehicles', [VehicleController::class, 'store'])->middleware('permission:manage_vehicles');
        Route::post('/students/{student}/assign-driver', [StudentAssignmentController::class, 'assignDriver'])->middleware('permission:manage_students');

        Route::get('/payments', [PaymentController::class, 'index'])->middleware('permission:manage_payments');
        Route::post('/payments', [PaymentController::class, 'store'])->middleware('permission:manage_payments');
        Route::get('/trip-statuses', [TripStatusController::class, 'index'])->middleware('permission:view_reports');
        Route::post('/trip-statuses', [TripStatusController::class, 'store'])->middleware('permission:manage_students');

        Route::prefix('admin')->group(function () {
            Route::get('/students', [StudentAdminController::class, 'index'])->middleware('permission:manage_students');
            Route::post('/students/{student}/approve', [StudentAdminController::class, 'approve'])->middleware('permission:approve_students');
            Route::post('/students/{student}/reject', [StudentAdminController::class, 'reject'])->middleware('permission:reject_students');
            Route::post('/students/{student}/suspend', [StudentAdminController::class, 'suspend'])->middleware('permission:manage_students');
            Route::post('/students/{student}/mark-paid', [StudentAdminController::class, 'markPaid'])->middleware('permission:manage_payments');
            Route::post('/students/{student}/change-driver', [StudentAdminController::class, 'changeDriver'])->middleware('permission:manage_students');
            Route::get('/reports/summary', [ReportController::class, 'summary'])->middleware('permission:view_reports');
        });
    });
});
