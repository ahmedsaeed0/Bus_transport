<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Enums\TripStatus;
use App\Enums\ApplicationStatus;
use App\Enums\DriverStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Student;
use App\Models\StudentTripStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverTripController extends Controller
{
    public function mark(Request $request, Student $student, string $status): JsonResponse
    {
        $allowed = [
            'picked-up' => TripStatus::PickedUp,
            'arrived-at-university' => TripStatus::ArrivedAtUniversity,
            'picked-up-from-university' => TripStatus::PickedUpFromUniversity,
            'dropped-off-home' => TripStatus::DroppedOffHome,
            'absent' => TripStatus::Absent,
            'not-found' => TripStatus::NotFound,
        ];

        abort_unless(isset($allowed[$status]), 404);

        $driver = Driver::query()->where('user_id', $request->user()->id)->firstOrFail();

        if (
            $student->driver_id !== $driver->id ||
            $student->application_status !== ApplicationStatus::Approved ||
            $student->payment_status !== PaymentStatus::Paid ||
            $driver->status !== DriverStatus::Active
        ) {
            return response()->json(['message' => 'This student is not available for the current driver.'], 403);
        }

        StudentTripStatus::updateOrCreate(
            [
                'student_id' => $student->id,
                'trip_date' => now()->toDateString(),
                'direction' => 'outbound',
            ],
            [
                'driver_id' => $driver->id,
                'period' => $student->study_period->value ?? $student->study_period,
                'status' => $allowed[$status],
                'updated_by' => $request->user()->id,
            ]
        );

        return response()->json(['message' => 'Trip status updated.']);
    }
}
