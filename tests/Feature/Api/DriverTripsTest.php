<?php

use App\Models\Area;
use App\Models\Driver;
use App\Models\Student;
use App\Models\University;
use App\Models\UniversityBranch;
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

    $farStudent = createAssignedStudent($driver, $university, $branch, $area, 'Far Student', '01000000002', 30.9000000, 31.9000000);
    $nearStudent = createAssignedStudent($driver, $university, $branch, $area, 'Near Student', '01000000003', 30.2000000, 31.2000000);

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
        'address' => "{$name} home",
        'latitude' => $latitude,
        'longitude' => $longitude,
        'landmark_image_path' => 'student-landmarks/test.png',
        'application_status' => 'approved',
        'payment_status' => 'paid',
    ]);
}
