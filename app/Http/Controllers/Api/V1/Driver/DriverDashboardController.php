<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Enums\ApplicationStatus;
use App\Enums\DriverStatus;
use App\Enums\PaymentStatus;
use App\Models\Driver;
use App\Models\Student;
use App\Http\Resources\StudentResource;
use App\Http\Resources\VehicleResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
                ->where('payment_status', PaymentStatus::Paid)
                ->orderBy('user_id')
                ->get()),
        ]);
    }

    public function nearest(Request $request): JsonResponse
    {
        $data = $request->validate([
            'driver_latitude' => ['required', 'numeric'],
            'driver_longitude' => ['required', 'numeric'],
        ]);

        $driver = Driver::query()->where('user_id', $request->user()->id)->firstOrFail();

        if ($driver->status !== DriverStatus::Active) {
            return response()->json(['message' => 'Driver is inactive.'], 403);
        }

        $students = Student::query()
            ->with(['user', 'university', 'branch', 'area', 'driver.user', 'driver.vehicle'])
            ->where('driver_id', $driver->id)
            ->where('application_status', ApplicationStatus::Approved)
            ->where('payment_status', PaymentStatus::Paid)
            ->get()
            ->sortBy(function (Student $student) use ($data) {
                return $this->haversine(
                    (float) $data['driver_latitude'],
                    (float) $data['driver_longitude'],
                    (float) $student->latitude,
                    (float) $student->longitude
                );
            })
            ->values();

        return response()->json(['data' => StudentResource::collection($students)]);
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
