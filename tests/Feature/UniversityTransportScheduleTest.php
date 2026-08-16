<?php

use App\Models\University;
use App\Models\UniversityTransportSchedule;
use App\Models\User;

test('admin university form exposes repeatable transport schedules', function () {
    $admin = User::create([
        'name' => 'Schedule Admin',
        'email' => 'schedule.admin@example.test',
        'phone' => '01077777777',
        'password' => 'password',
        'phone_verified_at' => now(),
        'user_type' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('filament.admin.resources.universities.create'))
        ->assertSuccessful()
        ->assertSee('مواعيد الترحيل')
        ->assertSee('إضافة موعد ترحيل');
});

test('schedule formats round trip times and clears irrelevant direction time', function () {
    $university = University::create(['name' => 'Timed University', 'is_active' => true]);

    $roundTrip = UniversityTransportSchedule::create([
        'university_id' => $university->id,
        'service_type' => 'round_trip',
        'outbound_time' => '07:00',
        'return_time' => '14:00',
        'is_active' => true,
    ]);
    $outbound = UniversityTransportSchedule::create([
        'university_id' => $university->id,
        'service_type' => 'outbound',
        'outbound_time' => '08:30',
        'return_time' => '15:00',
        'is_active' => true,
    ]);

    expect($roundTrip->displayName())->toBe('ذهاب 7:00 ص - عودة 2:00 م')
        ->and($outbound->return_time)->toBeNull()
        ->and($outbound->displayName())->toBe('ذهاب 8:30 ص');
});
