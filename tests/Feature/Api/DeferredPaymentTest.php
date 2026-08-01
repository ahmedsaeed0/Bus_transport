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

/**
 * قواعد سيناريو العمل الجديد:
 * - الدفع الآجل يركب مثل المدفوع.
 * - غير المدفوع لا يظهر للسائق إطلاقًا.
 * - السائق يخدم جامعة واحدة فقط.
 */
function makeDeferredScenario(string $paymentStatus): array
{
    $university = University::create([
        'name' => 'جامعة الاختبار',
        'outbound_time' => '07:00',
        'return_time' => '14:00',
        'is_active' => true,
    ]);

    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'الفرع الرئيسي',
        'address' => 'عنوان الفرع',
        'latitude' => 30.1000000,
        'longitude' => 31.1000000,
        'is_active' => true,
    ]);

    $area = Area::create(['name' => 'منطقة الاختبار', 'is_active' => true]);

    $driverUser = User::create([
        'name' => 'سائق الاختبار',
        'phone' => '0500000001',
        'email' => 'deferred.driver@example.test',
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
        'plate_number' => 'DEF123',
        'vehicle_type' => 'van',
        'color' => 'white',
        'capacity' => 13,
        'status' => 'active',
    ]);

    $studentUser = User::create([
        'name' => 'طالبة الدفع الآجل',
        'phone' => '0500000002',
        'email' => 'deferred.student@example.test',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $student = Student::create([
        'user_id' => $studentUser->id,
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'driver_id' => $driver->id,
        'service_type' => 'round_trip',
        'address' => 'بيت الطالبة',
        'latitude' => 30.2000000,
        'longitude' => 31.2000000,
        'landmark_image_path' => 'student-landmarks/test.png',
        'application_status' => 'approved',
        'payment_status' => $paymentStatus,
    ]);

    return [$driverUser, $driver, $student, $university];
}

test('deferred payment student still appears in driver trips', function () {
    [$driverUser, , $student] = makeDeferredScenario('deferred');

    Sanctum::actingAs($driverUser);

    $this->getJson('/api/v1/driver/trips?driver_latitude=30.19&driver_longitude=31.19&direction=outbound')
        ->assertOk()
        ->assertJsonPath('summary.students_count', 1)
        ->assertJsonPath('data.0.id', $student->id)
        ->assertJsonPath('data.0.payment_status', 'deferred');
});

test('deferred payment student can be marked picked up', function () {
    [$driverUser, , $student] = makeDeferredScenario('deferred');

    Sanctum::actingAs($driverUser);

    $this->postJson("/api/v1/driver/students/{$student->id}/picked-up")
        ->assertOk();

    $this->assertDatabaseHas('student_trip_statuses', [
        'student_id' => $student->id,
        'status' => 'picked_up',
        'direction' => 'outbound',
    ]);
});

test('unpaid student is hidden from driver trips and cannot be marked', function () {
    [$driverUser, , $student] = makeDeferredScenario('unpaid');

    Sanctum::actingAs($driverUser);

    $this->getJson('/api/v1/driver/trips?driver_latitude=30.19&driver_longitude=31.19&direction=outbound')
        ->assertOk()
        ->assertJsonPath('summary.students_count', 0);

    $this->postJson("/api/v1/driver/students/{$student->id}/picked-up")
        ->assertForbidden();
});

test('driver from another university cannot be assigned to the student', function () {
    [, , $student] = makeDeferredScenario('deferred');

    $manager = User::create([
        'name' => 'مدير',
        'phone' => '0500000009',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'admin',
    ]);

    Permission::firstOrCreate(['name' => 'manage_students']);
    $manager->givePermissionTo('manage_students');
    Sanctum::actingAs($manager);

    $otherUniversity = University::create(['name' => 'جامعة أخرى', 'is_active' => true]);

    $otherDriverUser = User::create([
        'name' => 'سائق جامعة أخرى',
        'phone' => '0500000010',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'driver',
    ]);

    $otherDriver = Driver::create([
        'user_id' => $otherDriverUser->id,
        'university_id' => $otherUniversity->id,
        'status' => 'active',
    ]);

    Vehicle::create([
        'driver_id' => $otherDriver->id,
        'plate_number' => 'OTH123',
        'vehicle_type' => 'van',
        'color' => 'blue',
        'capacity' => 13,
        'status' => 'active',
    ]);

    $this->postJson("/api/v1/students/{$student->id}/assign-driver", ['driver_id' => $otherDriver->id])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Driver belongs to a different university.');
});
