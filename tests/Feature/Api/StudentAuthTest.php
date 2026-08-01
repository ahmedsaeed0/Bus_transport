<?php

use App\Contracts\OtpSender;
use App\Enums\OtpPurpose;
use App\Models\Area;
use App\Models\OtpCode;
use App\Models\University;
use App\Models\UniversityBranch;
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
