<?php

use App\Models\Area;
use App\Models\Driver;
use App\Models\Student;
use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * سياسة الاستقبال إعداد على الجامعة نفسها، لا إجراء يدوي على الطالبة:
 * - auto_approve: الطلب يُقبل فورًا ويُسنَد له أقل السائقين حملًا.
 * - deferred_payment: الطلب يبدأ بحالة «دفع آجل».
 */
function makeUniversity(bool $autoApprove, bool $deferredPayment): array
{
    $university = University::create([
        'name' => 'جامعة السياسة',
        'outbound_time' => '07:00',
        'return_time' => '14:00',
        'auto_approve' => $autoApprove,
        'deferred_payment' => $deferredPayment,
        'is_active' => true,
    ]);

    $branch = UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'الفرع الرئيسي',
        'address' => 'عنوان',
        'latitude' => 15.5007000,
        'longitude' => 32.5599000,
        'is_active' => true,
    ]);

    $area = Area::create(['name' => 'منطقة', 'is_active' => true]);

    return [$university, $branch, $area];
}

function makeDriverFor(University $university, string $phone, int $capacity = 13): Driver
{
    $driverUser = User::create([
        'name' => 'سائق '.$phone,
        'phone' => $phone,
        'email' => "driver.{$phone}@example.test",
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
        'plate_number' => 'P'.$phone,
        'vehicle_type' => 'van',
        'color' => 'white',
        'capacity' => $capacity,
        'status' => 'active',
    ]);

    return $driver;
}

function applyingStudent(string $phone): User
{
    return User::create([
        'name' => 'طالبة '.$phone,
        'email' => "student.{$phone}@example.test",
        'phone' => $phone,
        'password' => Hash::make('password'),
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);
}

function submitApplication(User $user, University $university, UniversityBranch $branch, Area $area): void
{
    test()->actingAs($user)->post(route('student.application.store'), [
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'service_type' => 'round_trip',
        'address' => 'عنوان البيت',
        'latitude' => 15.5007000,
        'longitude' => 32.5599000,
        'landmark_image' => UploadedFile::fake()->image('landmark.jpg'),
    ])->assertRedirect(route('student.home'));
}

test('university with auto approve accepts the application and assigns a driver', function () {
    Storage::fake('public');

    [$university, $branch, $area] = makeUniversity(autoApprove: true, deferredPayment: true);
    $driver = makeDriverFor($university, '0500000021');
    $user = applyingStudent('0500000022');

    submitApplication($user, $university, $branch, $area);

    $student = Student::where('user_id', $user->id)->first();

    expect($student->application_status->value)->toBe('approved')
        ->and($student->payment_status->value)->toBe('deferred')
        ->and($student->driver_id)->toBe($driver->id);
});

test('university without auto approve leaves the application pending and unassigned', function () {
    Storage::fake('public');

    [$university, $branch, $area] = makeUniversity(autoApprove: false, deferredPayment: false);
    makeDriverFor($university, '0500000023');
    $user = applyingStudent('0500000024');

    submitApplication($user, $university, $branch, $area);

    $student = Student::where('user_id', $user->id)->first();

    expect($student->application_status->value)->toBe('pending')
        ->and($student->payment_status->value)->toBe('unpaid')
        ->and($student->driver_id)->toBeNull();
});

test('deferred payment toggle works without auto approve', function () {
    Storage::fake('public');

    [$university, $branch, $area] = makeUniversity(autoApprove: false, deferredPayment: true);
    $user = applyingStudent('0500000025');

    submitApplication($user, $university, $branch, $area);

    $student = Student::where('user_id', $user->id)->first();

    expect($student->application_status->value)->toBe('pending')
        ->and($student->payment_status->value)->toBe('deferred');
});

test('auto approve still accepts when every driver is full, leaving the driver unassigned', function () {
    Storage::fake('public');

    [$university, $branch, $area] = makeUniversity(autoApprove: true, deferredPayment: true);
    $driver = makeDriverFor($university, '0500000026', capacity: 1);

    // إشغال السعة الوحيدة
    Student::create([
        'user_id' => applyingStudent('0500000027')->id,
        'university_id' => $university->id,
        'university_branch_id' => $branch->id,
        'area_id' => $area->id,
        'driver_id' => $driver->id,
        'service_type' => 'outbound',
        'address' => 'بيت',
        'latitude' => 15.5,
        'longitude' => 32.5,
        'landmark_image_path' => 'student-landmarks/x.png',
        'application_status' => 'approved',
        'payment_status' => 'paid',
    ]);

    $user = applyingStudent('0500000028');
    submitApplication($user, $university, $branch, $area);

    $student = Student::where('user_id', $user->id)->first();

    expect($student->application_status->value)->toBe('approved')
        ->and($student->driver_id)->toBeNull();
});

test('auto approve never picks a driver from another university', function () {
    Storage::fake('public');

    [$university, $branch, $area] = makeUniversity(autoApprove: true, deferredPayment: false);

    $otherUniversity = University::create(['name' => 'جامعة أخرى', 'is_active' => true]);
    makeDriverFor($otherUniversity, '0500000029');

    $user = applyingStudent('0500000030');
    submitApplication($user, $university, $branch, $area);

    $student = Student::where('user_id', $user->id)->first();

    expect($student->application_status->value)->toBe('approved')
        ->and($student->driver_id)->toBeNull();
});
