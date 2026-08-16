<?php

use App\Models\Area;
use App\Models\Driver;
use App\Models\Student;
use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\UniversityTransportSchedule;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

test('driver trips are filtered by direction and ordered by nearest pickup point', function () {
    $university = University::create(['name' => 'Uni A', 'is_active' => true]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'Main Branch',
        'address' => 'Campus',
        'latitude' => 30.1000000,
        'longitude' => 31.1000000,
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Area A', 'is_active' => true]);

    $driverUser = User::create([
        'name' => 'Driver One',
        'phone' => '01000000001',
        'email' => 'driver@example.test',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'driver',
    ]);
    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'university_id' => $university->id,
        'status' => 'active',
    ]);
    Vehicle::create([
        'driver_id' => $driver->id,
        'plate_number' => 'BUS123',
        'vehicle_type' => 'van',
        'color' => 'white',
        'capacity' => 13,
        'status' => 'active',
    ]);

    $earlySchedule = UniversityTransportSchedule::create([
        'university_id' => $university->id,
        'service_type' => 'outbound',
        'outbound_time' => '07:00',
        'is_active' => true,
    ]);
    $lateSchedule = UniversityTransportSchedule::create([
        'university_id' => $university->id,
        'service_type' => 'outbound',
        'outbound_time' => '08:00',
        'is_active' => true,
    ]);

    $farStudent = createAssignedStudent($driver, $university, $branch, $area, 'Far Student', '01000000002', 30.9000000, 31.9000000, $lateSchedule);
    $nearStudent = createAssignedStudent($driver, $university, $branch, $area, 'Near Student', '01000000003', 30.2000000, 31.2000000, $earlySchedule);

    Sanctum::actingAs($driverUser);

    $response = $this->getJson('/api/v1/driver/trips?driver_latitude=30.1900000&driver_longitude=31.1900000&direction=outbound');

    $response
        ->assertOk()
        ->assertJsonPath('summary.students_count', 2)
        ->assertJsonPath('data.0.id', $nearStudent->id)
        ->assertJsonPath('data.1.id', $farStudent->id)
        ->assertJsonPath('data.0.route.direction', 'outbound')
        ->assertJsonPath('data.0.route.from.type', 'home')
        ->assertJsonPath('data.0.route.to.type', 'university')
        ->assertJsonStructure([
            'data' => [
                '*' => ['distance_km', 'route'],
            ],
        ]);

    $this->getJson('/api/v1/driver/trips?driver_latitude=30.1900000&driver_longitude=31.1900000&direction=outbound&transport_schedule_id='.$lateSchedule->id)
        ->assertOk()
        ->assertJsonPath('summary.students_count', 1)
        ->assertJsonPath('summary.transport_schedule.id', $lateSchedule->id)
        ->assertJsonPath('data.0.id', $farStudent->id);
});

test('driver starts a timed trip and student statuses are tracked inside that trip', function () {
    $university = University::create(['name' => 'Trip University', 'is_active' => true]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id, 'name' => 'Trip Branch', 'address' => 'Campus',
        'latitude' => 30.1, 'longitude' => 31.1, 'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Trip Area', 'is_active' => true]);
    $driverUser = User::create([
        'name' => 'Trip Driver', 'phone' => '01000000011', 'email' => 'trip.driver@example.test',
        'password' => Hash::make('password'), 'phone_verified_at' => now(), 'user_type' => 'driver',
    ]);
    $driver = Driver::create(['user_id' => $driverUser->id, 'university_id' => $university->id, 'status' => 'active']);
    $schedule = UniversityTransportSchedule::create([
        'university_id' => $university->id, 'service_type' => 'round_trip',
        'outbound_time' => '12:00', 'return_time' => '16:00', 'is_active' => true,
    ]);
    $outboundOnlySchedule = UniversityTransportSchedule::create([
        'university_id' => $university->id, 'service_type' => 'outbound',
        'outbound_time' => '12:00', 'is_active' => true,
    ]);
    $student = createAssignedStudent($driver, $university, $branch, $area, 'Trip Student', '01000000012', 30.2, 31.2, $schedule);
    $student->update(['service_type' => 'round_trip']);
    createAssignedStudent($driver, $university, $branch, $area, 'Outbound Student', '01000000013', 30.3, 31.3, $outboundOnlySchedule);
    Sanctum::actingAs($driverUser);

    $this->getJson('/api/v1/driver/trips/available')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.students_count', 2)
        ->assertJsonCount(2, 'data.0.transport_schedule_ids');

    $started = $this->postJson('/api/v1/driver/trips/start', [
        'transport_schedule_ids' => [$schedule->id, $outboundOnlySchedule->id],
        'university_branch_id' => $branch->id,
        'direction' => 'outbound',
    ])->assertOk()->assertJsonPath('data.students_count', 2);
    $tripId = $started->json('data.trip_id');

    $this->postJson("/api/v1/driver/students/{$student->id}/picked-up", [
        'direction' => 'outbound',
    ])->assertOk()->assertJsonPath('trip_id', $tripId);

    $this->assertDatabaseHas('student_trip_statuses', [
        'trip_run_id' => $tripId, 'student_id' => $student->id, 'status' => 'picked_up',
    ]);
});

function createAssignedStudent(
    Driver $driver,
    University $university,
    UniversityBranch $branch,
    Area $area,
    string $name,
    string $phone,
    float $latitude,
    float $longitude,
    ?UniversityTransportSchedule $schedule = null,
): Student {
    $user = User::create([
        'name' => $name,
        'phone' => $phone,
        'email' => "{$phone}@example.test",
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    return Student::create([
        'user_id' => $user->id,
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'driver_id' => $driver->id,
        'service_type' => 'outbound',
        'transport_schedule_id' => $schedule?->id,
        'address' => "{$name} home",
        'latitude' => $latitude,
        'longitude' => $longitude,
        'landmark_image_path' => 'student-landmarks/test.png',
        'application_status' => 'approved',
        'payment_status' => 'paid',
    ]);
}
