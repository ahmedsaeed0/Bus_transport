<?php

namespace App\Filament\Resources\Drivers\Schemas;

use App\Enums\DriverStatus;
use App\Models\Driver;
use App\Models\University;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class DriverForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user_name')
                    ->label('اسم السائق')
                    ->required(),
                TextInput::make('phone')
                    ->label('رقم الهاتف')
                    ->tel()
                    ->required()
                    ->rules(fn (?Driver $record): array => [
                        Rule::unique('users', 'phone')->ignore($record?->user_id),
                    ]),
                TextInput::make('password')
                    ->label('كلمة السر')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->minLength(6),
                Select::make('university_id')
                    ->label('الجامعة')
                    ->options(fn () => University::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->required()
                    ->helperText('السائق يخدم جامعة واحدة، ولن يظهر عند قبول طالبات جامعة أخرى.'),
                Select::make('status')
                    ->label('الحالة')
                    ->options(DriverStatus::class)
                    ->default('active')
                    ->required(),
            ]);
    }
}
