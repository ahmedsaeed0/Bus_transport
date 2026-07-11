<?php

namespace App\Filament\Resources\Vehicles\Schemas;

use App\Enums\VehicleStatus;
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
                    ->relationship('driver', 'id')
                    ->required(),
                TextInput::make('plate_number')
                    ->required(),
                TextInput::make('vehicle_type')
                    ->required(),
                TextInput::make('color')
                    ->required(),
                TextInput::make('capacity')
                    ->required()
                    ->numeric()
                    ->default(13),
                Select::make('status')
                    ->options(VehicleStatus::class)
                    ->default('active')
                    ->required(),
            ]);
    }
}
