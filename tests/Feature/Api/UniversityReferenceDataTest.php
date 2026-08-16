<?php

use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\UniversityTransportSchedule;

test('universities endpoint returns active universities with their allowed services and active branches', function () {
    $university = University::create([
        'name' => 'جامعة التطبيق',
        'available_service_types' => ['outbound', 'round_trip'],
        'is_active' => true,
    ]);
    UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'الفرع الفعّال',
        'address' => 'العنوان',
        'is_active' => true,
    ]);
    $schedule = UniversityTransportSchedule::create([
        'university_id' => $university->id,
        'service_type' => 'round_trip',
        'label' => 'الفترة الصباحية',
        'outbound_time' => '07:00',
        'return_time' => '14:00',
        'is_active' => true,
    ]);
    UniversityTransportSchedule::create([
        'university_id' => $university->id,
        'service_type' => 'return',
        'return_time' => '15:00',
        'is_active' => false,
    ]);
    UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'الفرع المتوقف',
        'address' => 'العنوان',
        'is_active' => false,
    ]);
    University::create(['name' => 'جامعة متوقفة', 'is_active' => false]);

    $this->getJson('/api/v1/universities')
        ->assertSuccessful()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $university->id)
        ->assertJsonPath('data.0.available_service_types', ['round_trip'])
        ->assertJsonPath('data.0.service_type_options.0.value', 'round_trip')
        ->assertJsonPath('data.0.transport_schedules.0.id', $schedule->id)
        ->assertJsonPath('data.0.transport_schedules.0.outbound_time', '07:00')
        ->assertJsonPath('data.0.transport_schedules.0.return_time', '14:00')
        ->assertJsonPath('data.0.transport_schedules.0.display_name', 'الفترة الصباحية — ذهاب 7:00 ص - عودة 2:00 م')
        ->assertJsonCount(1, 'data.0.transport_schedules')
        ->assertJsonCount(1, 'data.0.branches')
        ->assertJsonPath('data.0.branches.0.name', 'الفرع الفعّال')
        ->assertJsonMissing(['auto_approve' => false])
        ->assertJsonMissingPath('data.0.deferred_payment');
});
