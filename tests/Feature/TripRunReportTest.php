<?php

use App\Models\Area;
use App\Models\Driver;
use App\Models\Student;
use App\Models\StudentTripStatus;
use App\Models\TripRun;
use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\UniversityTransportSchedule;
use App\Models\User;

test('admin can view trip totals and student details in the operations panel', function () {
    $admin = User::create([
        'name' => 'Operations Admin', 'email' => 'operations@example.test', 'phone' => '01000000101',
        'password' => 'password', 'phone_verified_at' => now(), 'user_type' => 'admin',
    ]);
    $university = University::create(['name' => 'Report University', 'is_active' => true]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id, 'name' => 'Report Branch', 'address' => 'Campus',
        'latitude' => 24.1, 'longitude' => 39.1, 'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Report Area', 'is_active' => true]);
    $driverUser = User::create([
        'name' => 'Report Driver', 'email' => 'report.driver@example.test', 'phone' => '01000000102',
        'password' => 'password', 'phone_verified_at' => now(), 'user_type' => 'driver',
    ]);
    $driver = Driver::create(['user_id' => $driverUser->id, 'university_id' => $university->id, 'status' => 'active']);
    $schedule = UniversityTransportSchedule::create([
        'university_id' => $university->id, 'service_type' => 'outbound', 'outbound_time' => '12:00', 'is_active' => true,
    ]);
    $studentUser = User::create([
        'name' => 'Report Student', 'email' => 'report.student@example.test', 'phone' => '01000000103',
        'password' => 'password', 'phone_verified_at' => now(), 'user_type' => 'student',
    ]);
    $student = Student::create([
        'user_id' => $studentUser->id, 'university_id' => $university->id, 'university_branch_id' => $branch->id,
        'area_id' => $area->id, 'driver_id' => $driver->id, 'transport_schedule_id' => $schedule->id,
        'service_type' => 'outbound', 'address' => 'Home', 'latitude' => 24.2, 'longitude' => 39.2,
        'landmark_image_path' => 'test.png', 'application_status' => 'approved', 'payment_status' => 'paid',
    ]);
    $trip = TripRun::create([
        'driver_id' => $driver->id, 'university_id' => $university->id, 'university_branch_id' => $branch->id,
        'transport_schedule_id' => $schedule->id, 'trip_date' => today(), 'direction' => 'outbound',
        'scheduled_time' => '12:00', 'status' => 'in_progress', 'started_at' => now(),
    ]);
    StudentTripStatus::create([
        'trip_run_id' => $trip->id, 'student_id' => $student->id, 'driver_id' => $driver->id,
        'trip_date' => today(), 'direction' => 'outbound', 'status' => 'picked_up',
    ]);

    $this->actingAs($admin)
        ->get(route('filament.admin.resources.trip-runs.index'))
        ->assertSuccessful()
        ->assertSee('dir="rtl"', false)
        ->assertSee('متابعة الرحلات')
        ->assertSee('Report University');

    $this->actingAs($admin)
        ->get(route('filament.admin.resources.trip-runs.view', $trip))
        ->assertSuccessful()
        ->assertSee('Report Driver')
        ->assertSee('Report Branch');
});
