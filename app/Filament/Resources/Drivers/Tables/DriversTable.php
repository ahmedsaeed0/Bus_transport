<?php

namespace App\Filament\Resources\Drivers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DriversTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('السائق')
                    ->searchable(),
                TextColumn::make('user.phone')
                    ->label('رقم الهاتف')
                    ->searchable(),
                TextColumn::make('university.name')
                    ->label('الجامعة')
                    ->placeholder('غير محددة')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vehicle.capacity')
                    ->label('السعة')
                    ->placeholder('لا توجد مركبة')
                    ->badge(),
                TextColumn::make('students_count')
                    ->label('الطالبات المسندات')
                    ->counts('students')
                    ->badge(),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('آخر تحديث')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('university_id')
                    ->label('الجامعة')
                    ->relationship('university', 'name'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('تعديل'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('حذف المحدد'),
                ])->label('إجراءات جماعية'),
            ]);
    }
}
