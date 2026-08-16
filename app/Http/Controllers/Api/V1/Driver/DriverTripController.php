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
use App\Models\TripRun;
use App\Services\TripRunManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DriverTripController extends Controller
{
    public function __construct(private readonly TripRunManager $tripRuns) {}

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
            'trip_id' => ['nullable', 'integer', 'exists:trip_runs,id'],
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

        $trip = isset($data['trip_id'])
            ? TripRun::query()->whereBelongsTo($driver)->findOrFail($data['trip_id'])
            : $this->tripRuns->resolveForStudent($driver, $student, TripDirection::from($direction));

        if ($trip) {
            abort_unless($trip->direction->value === $direction, 422, 'Trip direction does not match.');
            abort_unless($trip->studentStatuses()->whereBelongsTo($student)->exists(), 403, 'Student is not assigned to this trip.');
        }

        StudentTripStatus::updateOrCreate(
            $trip ? [
                'trip_run_id' => $trip->id,
                'student_id' => $student->id,
            ] : [
                'student_id' => $student->id,
                'trip_date' => now()->toDateString(),
                'direction' => $direction,
            ],
            [
                'driver_id' => $driver->id,
                'trip_run_id' => $trip?->id,
                'trip_date' => $trip?->trip_date ?? now()->toDateString(),
                'direction' => $direction,
                'status' => $allowed[$status],
                'notes' => $data['notes'] ?? null,
                'updated_by' => $request->user()->id,
            ]
        );

        if ($trip) {
            $terminalStatuses = $trip->direction === TripDirection::Outbound
                ? [TripStatus::ArrivedAtUniversity, TripStatus::Absent, TripStatus::NotFound]
                : [TripStatus::DroppedOffHome, TripStatus::Absent, TripStatus::NotFound];

            if (! $trip->studentStatuses()->whereNotIn('status', $terminalStatuses)->exists()) {
                $trip->update(['status' => 'completed', 'completed_at' => now()]);
            }
        }

        return response()->json([
            'message' => 'Trip status updated.',
            'trip_id' => $trip->id,
            'trip_status' => $trip->fresh()->status,
        ]);
    }

    private function directionForStatus(string $status): string
    {
        return match ($status) {
            'picked-up-from-university', 'dropped-off-home' => TripDirection::Return->value,
            default => TripDirection::Outbound->value,
        };
    }
}
