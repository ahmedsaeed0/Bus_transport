<?php

namespace App\Filament\Resources\Universities\Tables;

use App\Enums\ServiceType;
use App\Models\University;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UniversitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('الجامعة')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('available_service_types')
                    ->label('خدمات الترحيل')
                    ->getStateUsing(fn (University $record): string => collect($record->allowedServiceTypes())
                        ->map(fn (string $type): ?string => ServiceType::from($type)->getLabel())
                        ->implode('، '))
                    ->badge(),
                IconColumn::make('auto_approve')
                    ->label('قبول تلقائي')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('gray'),
                IconColumn::make('deferred_payment')
                    ->label('دفع آجل')
                    ->boolean()
                    ->trueColor('warning')
                    ->falseColor('gray'),
                TextColumn::make('branches_count')
                    ->label('الفروع')
                    ->counts('branches')
                    ->badge(),
                TextColumn::make('drivers_count')
                    ->label('السائقون')
                    ->counts('drivers')
                    ->badge(),
                TextColumn::make('students_count')
                    ->label('الطالبات')
                    ->counts('students')
                    ->badge(),
                IconColumn::make('is_active')
                    ->label('مفعّلة')
                    ->boolean(),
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
                TernaryFilter::make('is_active')
                    ->label('مفعّلة'),
                TernaryFilter::make('auto_approve')
                    ->label('قبول تلقائي'),
                TernaryFilter::make('deferred_payment')
                    ->label('دفع آجل'),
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
