<?php

namespace App\Filament\Resources\UniversityBranches;

use App\Filament\Resources\UniversityBranches\Pages\CreateUniversityBranch;
use App\Filament\Resources\UniversityBranches\Pages\EditUniversityBranch;
use App\Filament\Resources\UniversityBranches\Pages\ListUniversityBranches;
use App\Filament\Resources\UniversityBranches\Schemas\UniversityBranchForm;
use App\Filament\Resources\UniversityBranches\Tables\UniversityBranchesTable;
use App\Models\UniversityBranch;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UniversityBranchResource extends Resource
{
    protected static ?string $model = UniversityBranch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $modelLabel = 'فرع جامعة';

    protected static ?string $pluralModelLabel = 'فروع الجامعات';

    protected static ?string $navigationLabel = 'فروع الجامعات';

    protected static string|\UnitEnum|null $navigationGroup = 'البيانات الأساسية';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return UniversityBranchForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UniversityBranchesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUniversityBranches::route('/'),
            'create' => CreateUniversityBranch::route('/create'),
            'edit' => EditUniversityBranch::route('/{record}/edit'),
        ];
    }
}
