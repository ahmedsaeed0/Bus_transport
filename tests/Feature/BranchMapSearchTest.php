<?php

use App\Models\University;
use App\Models\UniversityBranch;
use App\Models\User;
use App\Services\OpenStreetMapGeocoder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('admin can search branch locations through the internal map endpoint', function () {
    Http::preventStrayRequests();
    Http::fake([
        'nominatim.openstreetmap.org/search*' => Http::response([[
            'place_id' => 123,
            'display_name' => 'جامعة الملك سعود، الرياض، السعودية',
            'lat' => '24.7250',
            'lon' => '46.6200',
            'type' => 'university',
        ]]),
    ]);

    $admin = User::create([
        'name' => 'Map Admin',
        'email' => 'map.admin@example.test',
        'phone' => '01066666666',
        'password' => 'password',
        'phone_verified_at' => now(),
        'user_type' => 'admin',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.map.search', [
            'q' => 'جامعة الملك سعود',
            'latitude' => 24.7136,
            'longitude' => 46.6753,
        ]))
        ->assertSuccessful()
        ->assertJsonPath('data.0.name', 'جامعة الملك سعود')
        ->assertJsonPath('data.0.details', 'الرياض، السعودية')
        ->assertJsonPath('data.0.latitude', 24.725)
        ->assertJsonPath('data.0.longitude', 46.62);

    Http::assertSentCount(1);
});

test('student cannot use admin map search endpoint', function () {
    $student = User::create([
        'name' => 'Student',
        'email' => 'map.student@example.test',
        'phone' => '01066666667',
        'password' => 'password',
        'phone_verified_at' => now(),
        'user_type' => 'student',
    ]);

    $this->actingAs($student)
        ->getJson(route('admin.map.search', ['q' => 'جامعة الملك سعود']))
        ->assertForbidden();
});

test('branch search retries with a broader phrase when a detailed location has no results', function () {
    Http::preventStrayRequests();
    Http::fakeSequence()
        ->push([])
        ->push([[
            'place_id' => 456,
            'display_name' => 'جامعة طيبة، المدينة المنورة، السعودية',
            'lat' => '24.4812',
            'lon' => '39.5445',
            'type' => 'university',
        ]]);

    $results = app(OpenStreetMapGeocoder::class)
        ->search('جامعة طيبة المدينة المنورة العزيزية');

    expect($results)
        ->toHaveCount(1)
        ->and($results[0]['name'])->toBe('جامعة طيبة')
        ->and($results[0]['details'])->toBe('المدينة المنورة، السعودية');

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->data()['q'] === 'جامعة طيبة المدينة المنورة'
    );
});

test('university edit form renders the simplified branch map controls', function () {
    $admin = User::create([
        'name' => 'Branch Editor',
        'email' => 'branch.editor@example.test',
        'phone' => '01066666668',
        'password' => 'password',
        'phone_verified_at' => now(),
        'user_type' => 'admin',
    ]);
    $university = University::create(['name' => 'Map University', 'is_active' => true]);
    UniversityBranch::create([
        'university_id' => $university->id,
        'name' => 'Main Branch',
        'address' => 'Riyadh',
        'latitude' => 24.7136,
        'longitude' => 46.6753,
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('filament.admin.resources.universities.edit', $university))
        ->assertSuccessful()
        ->assertSee('اكتب اسم الجامعة')
        ->assertSee('ستظهر لك الخيارات تلقائيًا')
        ->assertSee('إظهار الخيارات')
        ->assertSee(asset('vendor/leaflet/leaflet.js'), false)
        ->assertDontSee('unpkg.com/leaflet', false);
});
