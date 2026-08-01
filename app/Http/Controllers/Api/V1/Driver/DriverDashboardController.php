<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Enums\ApplicationStatus;
use App\Enums\DriverStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Enums\TripDirection;
use App\Http\Controllers\Controller;
use App\Http\Resources\StudentResource;
use App\Http\Resources\VehicleResource;
use App\Models\Driver;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class DriverDashboardController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()]);
    }

    public function vehicle(Request $request): JsonResponse
    {
        $driver = Driver::query()->with('vehicle')->where('user_id', $request->user()->id)->firstOrFail();

        return response()->json(['data' => $driver->vehicle ? VehicleResource::make($driver->vehicle) : null]);
    }

    public function students(Request $request): JsonResponse
    {
        $driver = Driver::query()->where('user_id', $request->user()->id)->firstOrFail();

        if ($driver->status !== DriverStatus::Active) {
            return response()->json(['message' => 'Driver is inactive.'], 403);
        }

        return response()->json([
            'data' => StudentResource::collection(Student::query()->with(['user', 'university', 'branch', 'area', 'driver.user', 'driver.vehicle'])
                ->where('driver_id', $driver->id)
                ->where('application_status', ApplicationStatus::Approved)
                ->whereIn('payment_status', PaymentStatus::ridingValues())
                ->orderBy('user_id')
                ->get()),
        ]);
    }

    public function nearest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'driver_latitude' => ['required', 'numeric'],
            'driver_longitude' => ['required', 'numeric'],
            'direction' => ['nullable', Rule::in(array_column(TripDirection::cases(), 'value'))],
        ]);

        $driver = Driver::query()->where('user_id', $request->user()->id)->firstOrFail();

        if ($driver->status !== DriverStatus::Active) {
            return response()->json(['message' => 'Driver is inactive.'], 403);
        }

        $direction = $data['direction'] ?? TripDirection::Outbound->value;
        $students = $this->orderedTripStudents($driver, $data, $direction);

        return response()->json([
            'summary' => $this->tripSummary($students, $direction),
            'data' => StudentResource::collection($students),
        ]);
    }

    public function trips(Request $request): JsonResponse
    {
        $data = $request->validate([
            'driver_latitude' => ['required', 'numeric'],
            'driver_longitude' => ['required', 'numeric'],
            'direction' => ['required', Rule::in(array_column(TripDirection::cases(), 'value'))],
        ]);

        $driver = Driver::query()->where('user_id', $request->user()->id)->firstOrFail();

        if ($driver->status !== DriverStatus::Active) {
            return response()->json(['message' => 'Driver is inactive.'], 403);
        }

        $students = $this->orderedTripStudents($driver, $data, $data['direction']);

        return response()->json([
            'summary' => $this->tripSummary($students, $data['direction']),
            'data' => StudentResource::collection($students),
        ]);
    }

    private function orderedTripStudents(Driver $driver, array $data, string $direction): Collection
    {
        return Student::query()
            ->with([
                'user',
                'university',
                'branch',
                'area',
                'driver.user',
                'driver.vehicle',
                'tripStatuses' => fn ($query) => $query
                    ->where('trip_date', now()->toDateString())
                    ->where('direction', $direction),
            ])
            ->where('driver_id', $driver->id)
            ->where('application_status', ApplicationStatus::Approved)
            // مدفوع أو دفع آجل — الآجل يركب أيضًا
            ->whereIn('payment_status', PaymentStatus::ridingValues())
            ->whereIn('service_type', $this->serviceTypesForDirection($direction))
            ->get()
            ->map(function (Student $student) use ($data, $direction): Student {
                $pickupPoint = $this->pickupPoint($student, $direction);
                $student->distance_km = $this->haversine(
                    (float) $data['driver_latitude'],
                    (float) $data['driver_longitude'],
                    (float) $pickupPoint['latitude'],
                    (float) $pickupPoint['longitude'],
                );
                $student->route = $this->routeForStudent($student, $direction);

                return $student;
            })
            ->sortBy('distance_km')
            ->values();
    }

    private function serviceTypesForDirection(string $direction): array
    {
        return match ($direction) {
            TripDirection::Return->value => [ServiceType::Return->value, ServiceType::RoundTrip->value],
            default => [ServiceType::Outbound->value, ServiceType::RoundTrip->value],
        };
    }

    private function pickupPoint(Student $student, string $direction): array
    {
        if ($direction === TripDirection::Return->value && $student->branch?->latitude && $student->branch?->longitude) {
            return [
                'latitude' => (float) $student->branch->latitude,
                'longitude' => (float) $student->branch->longitude,
            ];
        }

        return [
            'latitude' => (float) $student->latitude,
            'longitude' => (float) $student->longitude,
        ];
    }

    private function routeForStudent(Student $student, string $direction): array
    {
        $home = [
            'type' => 'home',
            'label' => $student->address,
            'latitude' => $student->latitude,
            'longitude' => $student->longitude,
        ];

        $branch = [
            'type' => 'university',
            'label' => trim(($student->university?->name ?? '').' - '.($student->branch?->name ?? '')),
            'latitude' => $student->branch?->latitude,
            'longitude' => $student->branch?->longitude,
        ];

        return $direction === TripDirection::Return->value
            ? ['direction' => $direction, 'from' => $branch, 'to' => $home]
            : ['direction' => $direction, 'from' => $home, 'to' => $branch];
    }

    private function tripSummary(Collection $students, string $direction): array
    {
        return [
            'direction' => $direction,
            'students_count' => $students->count(),
        ];
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $earthRadius * $angle;
    }
}
