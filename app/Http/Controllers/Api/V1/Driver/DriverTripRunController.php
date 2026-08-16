<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Enums\DriverStatus;
use App\Enums\TripDirection;
use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\UniversityTransportSchedule;
use App\Services\TripRunManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DriverTripRunController extends Controller
{
    public function available(Request $request, TripRunManager $manager): JsonResponse
    {
        $driver = $this->driver($request);

        return response()->json(['data' => $manager->available($driver)]);
    }

    public function start(Request $request, TripRunManager $manager): JsonResponse
    {
        $data = $request->validate([
            'transport_schedule_id' => ['required_without:transport_schedule_ids', 'integer', 'exists:university_transport_schedules,id'],
            'transport_schedule_ids' => ['required_without:transport_schedule_id', 'array', 'min:1'],
            'transport_schedule_ids.*' => ['integer', 'distinct', 'exists:university_transport_schedules,id'],
            'university_branch_id' => ['required', 'integer', 'exists:university_branches,id'],
            'direction' => ['required', Rule::enum(TripDirection::class)],
        ]);
        $driver = $this->driver($request);
        $scheduleIds = collect($data['transport_schedule_ids'] ?? [$data['transport_schedule_id']]);
        $schedules = UniversityTransportSchedule::query()->whereKey($scheduleIds)->get();
        abort_if($schedules->contains(fn ($schedule) => $schedule->university_id !== $driver->university_id), 403);

        $trip = $manager->start($driver, $schedules, $data['university_branch_id'], TripDirection::from($data['direction']));

        return response()->json([
            'message' => 'Trip started.',
            'data' => [
                'trip_id' => $trip->id,
                'direction' => $trip->direction->value,
                'trip_date' => $trip->trip_date->toDateString(),
                'scheduled_time' => $trip->scheduled_time,
                'students_count' => $trip->student_statuses_count,
            ],
        ]);
    }

    private function driver(Request $request): Driver
    {
        $driver = Driver::query()->where('user_id', $request->user()->id)->firstOrFail();
        abort_if($driver->status !== DriverStatus::Active, 403, 'Driver is inactive.');

        return $driver;
    }
}
