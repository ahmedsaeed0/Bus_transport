<?php

namespace App\Console\Commands;

use App\Enums\TripDirection;
use App\Models\StudentTripStatus;
use App\Services\TripRunManager;
use Illuminate\Console\Command;
use Throwable;

class BackfillLegacyTripRuns extends Command
{
    protected $signature = 'trips:backfill-legacy';

    protected $description = 'Attach legacy student trip statuses to operational trip runs';

    public function handle(TripRunManager $tripRuns): int
    {
        $migrated = 0;
        $skipped = 0;

        StudentTripStatus::query()
            ->with(['student.transportSchedule', 'student.branch', 'driver'])
            ->whereNull('trip_run_id')
            ->lazyById()
            ->each(function (StudentTripStatus $legacy) use ($tripRuns, &$migrated, &$skipped): void {
                try {
                    $trip = $tripRuns->resolveForStudent(
                        $legacy->driver,
                        $legacy->student,
                        $legacy->direction instanceof TripDirection ? $legacy->direction : TripDirection::from($legacy->direction),
                        $legacy->trip_date->toDateString(),
                    );
                    $linked = $trip->studentStatuses()->where('student_id', $legacy->student_id)->firstOrFail();
                    $linked->forceFill([
                        'status' => $legacy->status,
                        'notes' => $legacy->notes,
                        'updated_by' => $legacy->updated_by,
                        'created_at' => $legacy->created_at,
                        'updated_at' => $legacy->updated_at,
                    ])->save();
                    $legacy->delete();
                    $migrated++;
                } catch (Throwable $exception) {
                    report($exception);
                    $skipped++;
                }
            });

        $this->info("Migrated: {$migrated}; skipped: {$skipped}");

        return self::SUCCESS;
    }
}
