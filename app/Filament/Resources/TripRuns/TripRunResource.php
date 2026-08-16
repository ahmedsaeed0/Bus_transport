<?php

namespace App\Filament\Resources\TripRuns;

use App\Filament\Resources\TripRuns\Pages\ListTripRuns;
use App\Filament\Resources\TripRuns\Pages\ViewTripRun;
use App\Filament\Resources\TripRuns\RelationManagers\StudentStatusesRelationManager;
use App\Filament\Resources\TripRuns\Tables\TripRunsTable;
use App\Models\TripRun;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TripRunResource extends Resource
{
    protected static ?string $model = TripRun::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $navigationLabel = 'متابعة الرحلات';

    protected static ?string $modelLabel = 'رحلة';

    protected static ?string $pluralModelLabel = 'متابعة الرحلات';

    protected static string|\UnitEnum|null $navigationGroup = 'إدارة التشغيل';

    public static function table(Table $table): Table
    {
        return TripRunsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('trip_date')->label('التاريخ')->date(),
            TextEntry::make('scheduled_time')->label('الموعد'),
            TextEntry::make('direction')->label('الاتجاه')->formatStateUsing(fn ($state) => ($state->value ?? $state) === 'outbound' ? 'ذهاب' : 'عودة'),
            TextEntry::make('driver.user.name')->label('السائق'),
            TextEntry::make('university.name')->label('الجامعة'),
            TextEntry::make('branch.name')->label('الفرع'),
        ])->columns(3);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['driver.user', 'university', 'branch', 'transportSchedule']);
    }

    public static function getRelations(): array
    {
        return [StudentStatusesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTripRuns::route('/'),
            'view' => ViewTripRun::route('/{record}'),
        ];
    }
}
