<?php

namespace App\Filament\Resources\TripRuns\Tables;

use App\Enums\TripStatus;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TripRunsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'studentStatuses',
                'studentStatuses as picked_up_count' => fn ($query) => $query->whereIn('status', [
                    TripStatus::PickedUp, TripStatus::ArrivedAtUniversity,
                    TripStatus::PickedUpFromUniversity, TripStatus::DroppedOffHome,
                ]),
                'studentStatuses as arrived_count' => fn ($query) => $query->where('status', TripStatus::ArrivedAtUniversity),
                'studentStatuses as absent_count' => fn ($query) => $query->where('status', TripStatus::Absent),
                'studentStatuses as not_found_count' => fn ($query) => $query->where('status', TripStatus::NotFound),
                'studentStatuses as home_count' => fn ($query) => $query->where('status', TripStatus::DroppedOffHome),
            ]))
            ->defaultSort('trip_date', 'desc')
            ->columns([
                TextColumn::make('trip_date')->label('التاريخ')->date()->sortable(),
                TextColumn::make('scheduled_time')->label('الموعد'),
                TextColumn::make('direction')->label('الاتجاه')->badge()->formatStateUsing(fn ($state) => ($state->value ?? $state) === 'outbound' ? 'ذهاب' : 'عودة'),
                TextColumn::make('university.name')->label('الجامعة')->searchable(),
                TextColumn::make('branch.name')->label('الفرع'),
                TextColumn::make('driver.user.name')->label('السائق')->searchable(),
                TextColumn::make('student_statuses_count')->label('الكل')->badge(),
                TextColumn::make('picked_up_count')->label('ركبن')->badge()->color('info'),
                TextColumn::make('arrived_count')->label('وصلن الجامعة')->badge()->color('success'),
                TextColumn::make('home_count')->label('وصلن المنزل')->badge()->color('success'),
                TextColumn::make('absent_count')->label('غائبات')->badge()->color('warning'),
                TextColumn::make('not_found_count')->label('غير موجودات')->badge()->color('danger'),
            ])
            ->filters([
                SelectFilter::make('direction')->label('الاتجاه')->options(['outbound' => 'ذهاب', 'return' => 'عودة']),
                SelectFilter::make('driver_id')->label('السائق')->relationship('driver.user', 'name')->searchable()->preload(),
            ])
            ->recordActions([ViewAction::make()->label('التفاصيل')]);
    }
}
