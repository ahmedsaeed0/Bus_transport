<?php

use App\Models\Area;
use App\Models\Student;
use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\UniversityTransportSchedule;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('guest opening student home is redirected to student login', function () {
    $this->get(route('student.home'))
        ->assertRedirect(route('student.login'));
});

test('student web application saves student data after login', function () {
    Storage::fake('public');

    $user = User::create([
        'name' => 'Web Student',
        'email' => 'web.student@example.com',
        'phone' => '01234567890',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $university = University::create([
        'name' => 'جامعة الخرطوم',
        'transport_service' => 'round_trip',
        'is_active' => true,
    ]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'المجمع الرئيسي',
        'address' => 'الخرطوم',
        'latitude' => 15.5007,
        'longitude' => 32.5599,
        'is_active' => true,
    ]);
    $schedule = UniversityTransportSchedule::create([
        'university_id' => $university->id,
        'service_type' => 'round_trip',
        'outbound_time' => '07:00',
        'return_time' => '14:00',
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'الصحافة', 'is_active' => true]);

    $response = $this
        ->actingAs($user)
        ->post(route('student.application.store'), [
            'university_id' => $university->id,
            'university_branch_id' => $branch->id,
            'area_id' => $area->id,
            'transport_schedule_id' => $schedule->id,
            'address' => 'البيت قرب المعلم المعروف',
            'latitude' => 15.5007000,
            'longitude' => 32.5599000,
            'landmark_image' => UploadedFile::fake()->image('landmark.jpg'),
            'notes' => 'ملاحظات من الطالبة',
        ]);

    $response
        ->assertRedirect(route('student.home'))
        ->assertSessionHas('status');

    $student = Student::where('user_id', $user->id)->first();

    expect($student)->not->toBeNull()
        ->and($student->university_id)->toBe($university->id)
        ->and($student->university_branch_id)->toBe($branch->id)
        ->and($student->area_id)->toBe($area->id)
        ->and($student->service_type->value)->toBe('round_trip')
        ->and($student->transport_schedule_id)->toBe($schedule->id)
        ->and($student->address)->toBe('البيت قرب المعلم المعروف')
        ->and($student->application_status->value)->toBe('pending')
        ->and($student->payment_status->value)->toBe('unpaid');

    Storage::disk('public')->assertExists($student->landmark_image_path);
});

test('student cannot submit a branch from another university', function () {
    Storage::fake('public');

    $user = User::create([
        'name' => 'Web Student Two',
        'email' => 'web.student.two@example.com',
        'phone' => '01234567891',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $selectedUniversity = University::create(['name' => 'جامعة أ', 'is_active' => true]);
    $otherUniversity = University::create(['name' => 'جامعة ب', 'is_active' => true]);
    $wrongBranch = UniversityBranch::create([
        'university_id' => $otherUniversity->id,
        'name' => 'فرع غير تابع',
        'address' => 'عنوان',
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'الرياض', 'is_active' => true]);

    $this
        ->actingAs($user)
        ->from(route('student.home'))
        ->post(route('student.application.store'), [
            'university_id' => $selectedUniversity->id,
            'university_branch_id' => $wrongBranch->id,
            'area_id' => $area->id,
            'service_type' => 'outbound',
            'address' => 'عنوان',
            'latitude' => 15.5007000,
            'longitude' => 32.5599000,
            'landmark_image' => UploadedFile::fake()->image('landmark.jpg'),
        ])
        ->assertRedirect(route('student.home'))
        ->assertSessionHasErrors('university_branch_id');

    expect(Student::where('user_id', $user->id)->exists())->toBeFalse();
});

test('student can only choose a transport service offered by the university', function () {
    Storage::fake('public');

    $user = User::create([
        'name' => 'Restricted Service Student',
        'email' => 'restricted.service@example.com',
        'phone' => '01234567893',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);
    $university = University::create([
        'name' => 'Return Only University',
        'transport_service' => 'return',
        'available_service_types' => ['return', 'round_trip'],
        'is_active' => true,
    ]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'Return Branch',
        'address' => 'Address',
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Service Area', 'is_active' => true]);

    expect($university->allowedServiceTypes())->toBe(['return', 'round_trip']);

    $this->actingAs($user)
        ->from(route('student.home'))
        ->post(route('student.application.store'), [
            'university_id' => $university->id,
            'university_branch_id' => $branch->id,
            'area_id' => $area->id,
            'service_type' => 'outbound',
            'address' => 'Address',
            'latitude' => 15.5,
            'longitude' => 32.5,
            'landmark_image' => UploadedFile::fake()->image('landmark.jpg'),
        ])
        ->assertRedirect(route('student.home'))
        ->assertSessionHasErrors('service_type');

    expect(Student::where('user_id', $user->id)->exists())->toBeFalse();
});

test('student with saved application cannot create or overwrite another application', function () {
    Storage::fake('public');

    $user = User::create([
        'name' => 'Saved Student',
        'email' => 'saved.student@example.com',
        'phone' => '01234567892',
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $university = University::create(['name' => 'Saved University', 'is_active' => true]);
    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'Saved Branch',
        'address' => 'Saved address',
        'is_active' => true,
    ]);
    $area = Area::create(['name' => 'Saved Area', 'is_active' => true]);

    $student = Student::create([
        'user_id' => $user->id,
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'service_type' => 'round_trip',
        'address' => 'Original saved address',
        'latitude' => 15.5007000,
        'longitude' => 32.5599000,
        'landmark_image_path' => 'student-landmarks/original.jpg',
        'application_status' => 'pending',
        'payment_status' => 'unpaid',
    ]);

    $this
        ->actingAs($user)
        ->from(route('student.home'))
        ->post(route('student.application.store'), [
            'university_id' => $university->id,
            'university_branch_id' => $branch->id,
            'area_id' => $area->id,
            'service_type' => 'outbound',
            'address' => 'New address should not save',
            'latitude' => 16.0000000,
            'longitude' => 33.0000000,
            'landmark_image' => UploadedFile::fake()->image('new-landmark.jpg'),
        ])
        ->assertRedirect(route('student.home'))
        ->assertSessionHasErrors('application');

    expect(Student::where('user_id', $user->id)->count())->toBe(1)
        ->and($student->fresh()->address)->toBe('Original saved address')
        ->and($student->fresh()->service_type->value)->toBe('round_trip');
});
