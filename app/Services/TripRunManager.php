<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Enums\TripDirection;
use App\Enums\TripStatus;
use App\Models\Driver;
use App\Models\Student;
use App\Models\StudentTripStatus;
use App\Models\TripRun;
use App\Models\UniversityTransportSchedule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TripRunManager
{
    public function available(Driver $driver): Collection
    {
        return $this->eligibleStudents($driver)
            ->flatMap(function (Student $student): array {
                $schedule = $student->transportSchedule;
                $directions = match ($student->service_type) {
                    ServiceType::Outbound => [TripDirection::Outbound],
                    ServiceType::Return => [TripDirection::Return],
                    ServiceType::RoundTrip => [TripDirection::Outbound, TripDirection::Return],
                };

                return array_map(fn (TripDirection $direction): array => [
                    'university_id' => $student->university_id,
                    'university' => $student->university?->name,
                    'university_branch_id' => $student->university_branch_id,
                    'branch' => $student->branch?->name,
                    'transport_schedule_id' => $student->transport_schedule_id,
                    'direction' => $direction->value,
                    'scheduled_time' => $direction === TripDirection::Outbound ? $schedule?->outbound_time : $schedule?->return_time,
                ], $directions);
            })
            ->groupBy(fn (array $trip): string => implode(':', [$trip['university_branch_id'], $trip['direction'], $trip['scheduled_time']]))
            ->map(function (Collection $group): array {
                $trip = $group->first();
                $trip['students_count'] = $group->count();
                $trip['transport_schedule_ids'] = $group->pluck('transport_schedule_id')->unique()->values()->all();
                unset($trip['transport_schedule_id']);

                return $trip;
            })->values();
    }

    public function start(Driver $driver, Collection $schedules, int $branchId, TripDirection $direction, ?string $tripDate = null): TripRun
    {
        $scheduleIds = $schedules->pluck('id')->sort()->values();
        $schedule = $schedules->first();
        $scheduledTime = $direction === TripDirection::Outbound ? $schedule?->outbound_time : $schedule?->return_time;
        abort_if($schedules->isEmpty() || $schedules->contains(fn ($item) => $item->university_id !== $schedule->university_id), 422, 'Invalid schedule group.');
        abort_if($schedules->contains(fn ($item) => ($direction === TripDirection::Outbound ? $item->outbound_time : $item->return_time) !== $scheduledTime), 422, 'Schedules must have the same trip time.');

        $students = $this->eligibleStudents($driver)
            ->whereIn('transport_schedule_id', $scheduleIds)
            ->where('university_branch_id', $branchId)
            ->filter(fn (Student $student): bool => in_array($student->service_type, $this->serviceTypes($direction), true));

        abort_if($students->isEmpty(), 422, 'No students are assigned to this trip.');

        return DB::transaction(function () use ($driver, $schedule, $scheduleIds, $scheduledTime, $branchId, $direction, $students, $tripDate): TripRun {
            $date = $tripDate ?? now()->toDateString();
            $trip = TripRun::query()
                ->where('driver_id', $driver->id)
                ->where('university_branch_id', $branchId)
                ->where('schedule_key', $scheduleIds->implode('-'))
                ->whereDate('trip_date', $date)
                ->where('direction', $direction->value)
                ->first();

            $trip ??= TripRun::query()->create([
                'driver_id' => $driver->id,
                'university_branch_id' => $branchId,
                'schedule_key' => $scheduleIds->implode('-'),
                'trip_date' => $date,
                'direction' => $direction->value,
                'university_id' => $schedule->university_id,
                'transport_schedule_id' => $scheduleIds->count() === 1 ? $schedule->id : null,
                'transport_schedule_ids' => $scheduleIds->all(),
                'scheduled_time' => $scheduledTime,
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            foreach ($students as $student) {
                StudentTripStatus::query()->firstOrCreate([
                    'trip_run_id' => $trip->id,
                    'student_id' => $student->id,
                ], [
                    'driver_id' => $driver->id,
                    'trip_date' => $trip->trip_date,
                    'direction' => $direction,
                    'status' => TripStatus::Pending,
                ]);
            }

            return $trip->loadCount('studentStatuses');
        });
    }

    public function resolveForStudent(Driver $driver, Student $student, TripDirection $direction, ?string $tripDate = null): TripRun
    {
        abort_unless($student->university_branch_id, 422, 'Student has no university branch.');

        if (! $student->transport_schedule_id) {
            return $this->startLegacy($driver, $student, $direction, $tripDate);
        }

        $card = $this->available($driver)->first(fn (array $trip): bool => $trip['university_branch_id'] === $student->university_branch_id
            && $trip['direction'] === $direction->value
            && in_array($student->transport_schedule_id, $trip['transport_schedule_ids'], true)
        );
        abort_unless($card, 422, 'No operational trip is available for this student.');

        $schedules = UniversityTransportSchedule::query()
            ->whereKey($card['transport_schedule_ids'])
            ->get();

        return $this->start($driver, $schedules, $student->university_branch_id, $direction, $tripDate);
    }

    private function startLegacy(Driver $driver, Student $student, TripDirection $direction, ?string $tripDate): TripRun
    {
        $students = $this->eligibleStudents($driver, false)
            ->whereNull('transport_schedule_id')
            ->where('university_branch_id', $student->university_branch_id)
            ->filter(fn (Student $item): bool => in_array($item->service_type, $this->serviceTypes($direction), true));

        return DB::transaction(function () use ($driver, $student, $direction, $tripDate, $students): TripRun {
            $date = $tripDate ?? now()->toDateString();
            $trip = TripRun::query()
                ->where('driver_id', $driver->id)
                ->where('university_branch_id', $student->university_branch_id)
                ->where('schedule_key', 'legacy-'.$direction->value)
                ->whereDate('trip_date', $date)
                ->where('direction', $direction->value)
                ->first();

            $trip ??= TripRun::query()->create([
                'driver_id' => $driver->id,
                'university_branch_id' => $student->university_branch_id,
                'schedule_key' => 'legacy-'.$direction->value,
                'trip_date' => $date,
                'direction' => $direction->value,
                'university_id' => $student->university_id,
                'transport_schedule_ids' => [],
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            foreach ($students as $item) {
                StudentTripStatus::query()->firstOrCreate([
                    'trip_run_id' => $trip->id,
                    'student_id' => $item->id,
                ], [
                    'driver_id' => $driver->id,
                    'trip_date' => $trip->trip_date,
                    'direction' => $direction,
                    'status' => TripStatus::Pending,
                ]);
            }

            return $trip->loadCount('studentStatuses');
        });
    }

    private function eligibleStudents(Driver $driver, bool $requiresSchedule = true): Collection
    {
        return Student::query()->with(['user', 'university', 'branch', 'transportSchedule'])
            ->whereBelongsTo($driver)
            ->where('application_status', ApplicationStatus::Approved)
            ->whereIn('payment_status', PaymentStatus::ridingValues())
            ->when($requiresSchedule, fn ($query) => $query->whereNotNull('transport_schedule_id'))
            ->get();
    }

    private function serviceTypes(TripDirection $direction): array
    {
        return $direction === TripDirection::Outbound
            ? [ServiceType::Outbound, ServiceType::RoundTrip]
            : [ServiceType::Return, ServiceType::RoundTrip];
    }
}
