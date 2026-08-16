<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Utilities\Get;

class BranchLocationFields
{
    /** @return array<int, mixed> */
    public static function components(bool $includeUniversity = false): array
    {
        $fields = [];

        if ($includeUniversity) {
            $fields[] = Select::make('university_id')
                ->label('الجامعة')
                ->relationship('university', 'name')
                ->searchable()
                ->preload()
                ->required();
        }

        return [
            ...$fields,
            TextInput::make('name')->label('اسم الفرع')->required(),
            ViewField::make('map_picker')
                ->label('تحديد الفرع على الخريطة')
                ->view('filament.forms.branch-map-picker')
                ->required(fn (Get $get): bool => blank($get('latitude')) || blank($get('longitude')))
                ->dehydrated(false)
                ->columnSpanFull(),
            TextInput::make('address')->label('العنوان')->required()->columnSpanFull(),
            Hidden::make('latitude')->required(),
            Hidden::make('longitude')->required(),
            Toggle::make('is_active')->label('مفعّل')->default(true),
        ];
    }
}
