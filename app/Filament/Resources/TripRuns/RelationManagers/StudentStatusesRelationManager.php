<?php

namespace App\Filament\Resources\TripRuns\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudentStatusesRelationManager extends RelationManager
{
    protected static string $relationship = 'studentStatuses';

    protected static ?string $title = 'طالبات الرحلة وحالاتهن';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('student.user.name')->label('الطالبة')->searchable(),
            TextColumn::make('student.user.phone')->label('الهاتف'),
            TextColumn::make('status')->label('الحالة')->badge()->formatStateUsing(fn ($state) => match ($state->value ?? $state) {
                'pending' => 'في الانتظار', 'picked_up' => 'ركبت', 'arrived_at_university' => 'وصلت الجامعة',
                'picked_up_from_university' => 'ركبت من الجامعة', 'dropped_off_home' => 'وصلت المنزل',
                'absent' => 'غائبة', 'not_found' => 'لم يتم العثور عليها', default => $state,
            }),
            TextColumn::make('notes')->label('ملاحظات')->wrap(),
            TextColumn::make('updated_at')->label('آخر تحديث')->dateTime(),
        ]);
    }
}
