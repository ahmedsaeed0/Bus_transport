<?php

namespace App\Filament\Resources\Drivers\Pages;

use App\Enums\UserType;
use App\Filament\Resources\Drivers\DriverResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditDriver extends EditRecord
{
    protected static string $resource = DriverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['user_name'] = $this->record->user?->name;
        $data['phone'] = $this->record->user?->phone;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $userData = [
            'name' => $data['user_name'],
            'phone' => $data['phone'],
            'email' => self::driverEmail($data['phone']),
            'user_type' => UserType::Driver,
        ];

        if (filled($data['password'] ?? null)) {
            $userData['password'] = $data['password'];
        }

        $record->user()->update($userData);

        $record->update([
            'university_id' => $data['university_id'],
            'status' => $data['status'],
        ]);

        return $record;
    }

    private static function driverEmail(string $phone): string
    {
        $safePhone = preg_replace('/[^0-9]/', '', $phone);

        return "driver-{$safePhone}@bus.local";
    }
}
