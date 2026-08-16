<?php

use App\Contracts\OtpSender;
use App\Enums\OtpPurpose;
use App\Models\Area;
use App\Models\OtpCode;
use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\UniversityTransportSchedule;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    app()->bind(OtpSender::class, function () {
        return new class implements OtpSender
        {
            public array $sent = [];

            public function send(string $phone, string $otp): void
            {
                $this->sent[] = compact('phone', 'otp');
                app()->instance('test.otp', $otp);
            }
        };
    });
});

test('student can request otp', function () {
    $response = $this->postJson('/api/v1/student/auth/request-otp', [
        'phone' => '01012345678',
    ]);

    $response->assertOk()->assertJson(['message' => 'OTP sent successfully.']);

    $this->assertDatabaseHas('otp_codes', [
        'phone' => '01012345678',
        'purpose' => OtpPurpose::StudentLogin->value,
    ]);
});

test('student can verify otp and receive token', function () {
    $phone = '01012345679';
    $otp = '123456';

    OtpCode::create([
        'phone' => $phone,
        'code' => Hash::make($otp),
        'purpose' => OtpPurpose::StudentLogin,
        'expires_at' => now()->addMinutes(10),
    ]);

    $response = $this->postJson('/api/v1/student/auth/verify-otp', [
        'phone' => $phone,
        'otp' => $otp,
        'name' => 'Test Student',
    ]);

    $response->assertOk()->assertJsonStructure(['message', 'token', 'user']);
    $this->assertDatabaseHas('users', [
        'phone' => $phone,
        'user_type' => 'student',
    ]);
});

test('student can verify with local testing otp', function () {
    $response = $this->postJson('/api/v1/student/auth/verify-otp', [
        'phone' => '01012345000',
        'otp' => '00000',
        'name' => 'Testing Student',
    ]);

    $response->assertOk()->assertJsonStructure(['message', 'token', 'user']);
    $this->assertDatabaseHas('users', [
        'phone' => '01012345000',
        'user_type' => 'student',
    ]);
});

test('student can submit application after authentication', function () {
    $user = User::create([
        'name' => 'Student One',
        'phone' => '01099999999',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $university = University::create(['name' => 'Uni A', 'is_active' => true]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'Branch A',
        'address' => 'Branch address',
        'latitude' => 30.1,
        'longitude' => 31.2,
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Area A', 'is_active' => true]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/student/application', [
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'service_type' => 'outbound',
        'address' => 'My home address',
        'latitude' => 30.5,
        'longitude' => 31.5,
        'landmark_image_path' => 'landmarks/home.jpg',
        'notes' => 'Near the mall',
    ]);

    $response->assertCreated()->assertJsonPath('student.address', 'My home address');
});

test('student api rejects a service unavailable at the university and a branch from another university', function () {
    $user = User::create([
        'name' => 'Restricted API Student',
        'phone' => '01099999998',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);
    $university = University::create([
        'name' => 'Return University',
        'available_service_types' => ['return'],
        'is_active' => true,
    ]);
    $otherUniversity = University::create(['name' => 'Other University', 'is_active' => true]);
    $wrongBranch = UniversityBranch::create([
        'university_id' => $otherUniversity->id,
        'name' => 'Wrong Branch',
        'address' => 'Address',
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Area', 'is_active' => true]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/student/application', [
        'university_id' => $university->id,
        'university_branch_id' => $wrongBranch->id,
        'area_id' => $area->id,
        'service_type' => 'outbound',
        'address' => 'Address',
        'latitude' => 30.5,
        'longitude' => 31.5,
        'landmark_image_path' => 'landmarks/home.jpg',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['university_branch_id', 'service_type']);
});

test('student api saves the selected university schedule and derives its service type', function () {
    $user = User::create([
        'name' => 'Scheduled Student',
        'phone' => '01099999997',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);
    $university = University::create(['name' => 'Scheduled University', 'is_active' => true]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'Main Branch',
        'address' => 'Campus',
        'is_active' => true,
    ]);
    $schedule = UniversityTransportSchedule::create([
        'university_id' => $university->id,
        'service_type' => 'round_trip',
        'outbound_time' => '07:00',
        'return_time' => '14:00',
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Scheduled Area', 'is_active' => true]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/student/application', [
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'transport_schedule_id' => $schedule->id,
        'address' => 'Home',
        'latitude' => 30.5,
        'longitude' => 31.5,
        'landmark_image_path' => 'landmarks/home.jpg',
    ])->assertCreated()
        ->assertJsonPath('student.service_type', 'round_trip')
        ->assertJsonPath('student.transport_schedule.id', $schedule->id)
        ->assertJsonPath('student.transport_schedule.outbound_time', '07:00');

    expect($user->student->transport_schedule_id)->toBe($schedule->id)
        ->and($user->student->service_type->value)->toBe('round_trip');
});
