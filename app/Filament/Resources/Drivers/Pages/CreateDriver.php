<?php

namespace App\Filament\Resources\Drivers\Pages;

use App\Enums\UserType;
use App\Filament\Resources\Drivers\DriverResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateDriver extends CreateRecord
{
    protected static string $resource = DriverResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = User::query()->create([
            'name' => $data['user_name'],
            'phone' => $data['phone'],
            'email' => self::driverEmail($data['phone']),
            'password' => $data['password'],
            'user_type' => UserType::Driver,
        ]);

        return static::getModel()::query()->create([
            'user_id' => $user->id,
            'university_id' => $data['university_id'],
            'status' => $data['status'],
        ]);
    }

    private static function driverEmail(string $phone): string
    {
        $safePhone = preg_replace('/[^0-9]/', '', $phone);

        return "driver-{$safePhone}@bus.local";
    }
}
