<?php

use App\Enums\ApplicationStatus;
use App\Enums\OtpPurpose;
use App\Models\Area;
use App\Models\OtpCode;
use App\Models\Student;
use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('existing student phone logs in to the same account and keeps saved data', function () {
    $user = User::create([
        'name' => 'Existing Student',
        'email' => 'existing.student@example.com',
        'phone' => '0911111111',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $university = University::create(['name' => 'Existing University', 'is_active' => true]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'Existing Branch',
        'address' => 'Branch address',
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Existing Area', 'is_active' => true]);

    $student = Student::create([
        'user_id' => $user->id,
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'service_type' => 'round_trip',
        'address' => 'Saved home address',
        'latitude' => 15.5007000,
        'longitude' => 32.5599000,
        'landmark_image_path' => 'student-landmarks/saved.jpg',
        'application_status' => ApplicationStatus::Pending,
        'payment_status' => 'unpaid',
    ]);

    $otp = '123456';

    OtpCode::create([
        'phone' => $user->phone,
        'code' => Hash::make($otp),
        'purpose' => OtpPurpose::StudentLogin,
        'expires_at' => now()->addMinutes(10),
    ]);

    $this
        ->withSession([
            'student_auth_phone' => $user->phone,
            'student_auth_mode' => 'login',
            'student_auth_has_application' => true,
        ])
        ->post(route('student.otp.verify'), ['otp' => $otp])
        ->assertRedirect(route('student.home'))
        ->assertSessionHas('status', 'تم تسجيل الدخول. بياناتك السابقة موجودة كما هي.');

    $this->assertAuthenticatedAs($user);
    expect(Student::where('user_id', $user->id)->count())->toBe(1)
        ->and($student->fresh()->address)->toBe('Saved home address')
        ->and(User::where('phone', $user->phone)->count())->toBe(1);
});

test('new student phone creates a student user after otp verification', function () {
    $phone = '0922222222';
    $otp = '654321';

    OtpCode::create([
        'phone' => $phone,
        'code' => Hash::make($otp),
        'purpose' => OtpPurpose::StudentLogin,
        'expires_at' => now()->addMinutes(10),
    ]);

    $this
        ->withSession([
            'student_auth_phone' => $phone,
            'student_auth_name' => 'New Student',
            'student_auth_mode' => 'register',
        ])
        ->post(route('student.otp.verify'), ['otp' => $otp])
        ->assertRedirect(route('student.home'))
        ->assertSessionHas('status', 'تم إنشاء الحساب. كملي بيانات طلب الترحيل.');

    $user = User::where('phone', $phone)->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('New Student')
        ->and($user->user_type->value)->toBe('student');

    $this->assertAuthenticatedAs($user);
});

test('login otp request rejects unregistered phone', function () {
    $this
        ->post(route('student.login.otp.request'), [
            'phone' => '0933333333',
        ])
        ->assertSessionHasErrors('phone');

    expect(User::where('phone', '0933333333')->exists())->toBeFalse();
});

test('register otp request rejects an already registered phone', function () {
    User::create([
        'name' => 'Existing Student',
        'email' => 'already.exists@example.com',
        'phone' => '0944444444',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $this
        ->post(route('student.register.otp.request'), [
            'name' => 'Another Student',
            'phone' => '0944444444',
        ])
        ->assertSessionHasErrors('phone');

    expect(User::where('phone', '0944444444')->count())->toBe(1);
});

test('register otp request stores registration mode for new phone', function () {
    $this
        ->post(route('student.register.otp.request'), [
            'name' => 'Fresh Student',
            'phone' => '0955555555',
        ])
        ->assertRedirect(route('student.otp'))
        ->assertSessionHas('student_auth_mode', 'register')
        ->assertSessionHas('student_auth_name', 'Fresh Student');
});

test('login otp request stores login mode for existing phone', function () {
    User::create([
        'name' => 'Login Student',
        'email' => 'login.student@example.com',
        'phone' => '0966666666',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $this
        ->post(route('student.login.otp.request'), [
            'phone' => '0966666666',
        ])
        ->assertRedirect(route('student.otp'))
        ->assertSessionHas('student_auth_mode', 'login')
        ->assertSessionHas('student_auth_existing_name', 'Login Student');
});
