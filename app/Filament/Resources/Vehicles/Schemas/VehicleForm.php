<?php

namespace App\Filament\Resources\Vehicles\Schemas;

use App\Enums\VehicleStatus;
use App\Models\Driver;
use App\Models\Vehicle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class VehicleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('driver_id')
                    ->label('السائق')
                    ->options(fn (?Vehicle $record) => self::availableDriversQuery($record)
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Driver $driver) => [$driver->id => self::driverLabel($driver)]))
                    ->getSearchResultsUsing(fn (string $search, ?Vehicle $record): array => self::availableDriversQuery($record)
                        ->whereHas('user', fn ($query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%"))
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Driver $driver) => [$driver->id => self::driverLabel($driver)])
                        ->all())
                    ->getOptionLabelUsing(fn ($value): ?string => ($driver = Driver::query()->with('user')->find($value))
                        ? self::driverLabel($driver)
                        : null)
                    ->searchable()
                    ->required(),
                TextInput::make('plate_number')
                    ->label('رقم اللوحة')
                    ->required(),
                TextInput::make('vehicle_type')
                    ->label('نوع المركبة')
                    ->required(),
                TextInput::make('color')
                    ->label('اللون')
                    ->required(),
                TextInput::make('capacity')
                    ->label('السعة')
                    ->required()
                    ->numeric()
                    ->default(13),
                Select::make('status')
                    ->label('الحالة')
                    ->options(VehicleStatus::class)
                    ->default('active')
                    ->required(),
            ]);
    }

    private static function availableDriversQuery(?Vehicle $record)
    {
        return Driver::query()
            ->with('user')
            ->where(function ($query) use ($record) {
                $query->whereDoesntHave('vehicle');

                if ($record?->driver_id) {
                    $query->orWhere('id', $record->driver_id);
                }
            })
            ->orderBy('id');
    }

    private static function driverLabel(Driver $driver): string
    {
        $name = $driver->user?->name ?: "سائق رقم {$driver->id}";
        $phone = $driver->user?->phone;

        return $phone ? "{$name} - {$phone}" : $name;
    }
}
