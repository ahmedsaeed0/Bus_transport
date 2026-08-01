<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Enums\ApplicationStatus;
use App\Enums\DriverStatus;
use App\Enums\PaymentStatus;
use App\Enums\TripDirection;
use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Student;
use App\Models\StudentTripStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

        $data = $request->validate([
            'direction' => ['nullable', Rule::in(array_column(TripDirection::cases(), 'value'))],
            'notes' => ['nullable', 'string'],
        ]);

        $driver = Driver::query()->where('user_id', $request->user()->id)->firstOrFail();

        if (
            $student->driver_id !== $driver->id ||
            $student->application_status !== ApplicationStatus::Approved ||
            // مدفوع أو دفع آجل — الآجل يركب أيضًا
            ! in_array($student->payment_status->value, PaymentStatus::ridingValues(), true) ||
            $driver->status !== DriverStatus::Active
        ) {
            return response()->json(['message' => 'This student is not available for the current driver.'], 403);
        }

        $direction = $data['direction'] ?? $this->directionForStatus($status);

        StudentTripStatus::updateOrCreate(
            [
                'student_id' => $student->id,
                'trip_date' => now()->toDateString(),
                'direction' => $direction,
            ],
            [
                'driver_id' => $driver->id,
                'status' => $allowed[$status],
                'notes' => $data['notes'] ?? null,
                'updated_by' => $request->user()->id,
            ]
        );

        return response()->json(['message' => 'Trip status updated.']);
    }

    private function directionForStatus(string $status): string
    {
        return match ($status) {
            'picked-up-from-university', 'dropped-off-home' => TripDirection::Return->value,
            default => TripDirection::Outbound->value,
        };
    }
}
