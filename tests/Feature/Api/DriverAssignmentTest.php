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
use Spatie\Permission\Models\Permission;

function actingManager(): User
{
    $user = User::create([
        'name' => 'Manager',
        'phone' => '01111111111',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'admin',
    ]);

    Permission::firstOrCreate(['name' => 'manage_students']);
    $user->givePermissionTo('manage_students');

    Sanctum::actingAs($user);

    return $user;
}

test('driver assignment respects vehicle capacity', function () {
    actingManager();

    $university = University::create(['name' => 'Uni A', 'is_active' => true]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'Branch A',
        'address' => 'Branch address',
        'latitude' => 30.1,
        'longitude' => 31.2,
        'is_active' => true,
    ]);
    $driverUser = User::create([
        'name' => 'Driver',
        'phone' => '01111111112',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'driver',
    ]);
    // السائق يخدم جامعة واحدة — لا بد أن تطابق جامعة الطالبة
    $driver = Driver::create([
        'user_id' => $driverUser->id,
        'university_id' => $university->id,
        'status' => 'active',
    ]);
    Vehicle::create([
        'driver_id' => $driver->id,
        'plate_number' => 'ABC123',
        'vehicle_type' => 'van',
        'color' => 'white',
        'capacity' => 1,
        'status' => 'active',
    ]);
    $area = Area::create(['name' => 'Area A', 'is_active' => true]);

    $student = Student::create([
        'user_id' => User::create([
            'name' => 'Student',
            'phone' => '01111111113',
            'password' => Hash::make('password'),
            'phone_verified_at' => now(),
            'user_type' => 'student',
        ])->id,
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'service_type' => 'outbound',
        'address' => 'Home',
        'latitude' => 30.2,
        'longitude' => 31.2,
        'landmark_image_path' => 'img.jpg',
        'application_status' => 'draft',
        'payment_status' => 'unpaid',
    ]);

    $this->postJson("/api/v1/students/{$student->id}/assign-driver", [
        'driver_id' => $driver->id,
    ])
        ->assertOk();
});
