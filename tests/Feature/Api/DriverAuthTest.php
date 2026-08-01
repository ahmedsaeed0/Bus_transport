<?php

use App\Models\Driver;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('driver can verify with local testing otp', function () {
    $user = User::create([
        'name' => 'Testing Driver',
        'email' => 'testing.driver@example.test',
        'phone' => '01055550000',
        'password' => Hash::make('password'),
        'phone_verified_at' => null,
        'user_type' => 'driver',
    ]);

    Driver::create([
        'user_id' => $user->id,
        'status' => 'active',
    ]);

    $response = $this->postJson('/api/v1/driver/auth/verify-otp', [
        'phone' => '01055550000',
        'otp' => '00000',
    ]);

    $response->assertOk()->assertJsonStructure(['message', 'token', 'user']);
});
