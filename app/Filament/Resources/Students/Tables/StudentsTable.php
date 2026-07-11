<?php

namespace App\Filament\Resources\Students\Tables;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Models\Driver;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Student')->searchable()->sortable(),
                TextColumn::make('user.phone')->label('Phone')->searchable(),
                TextColumn::make('university.name')->searchable()->sortable(),
                TextColumn::make('branch.name')->label('Branch')->searchable(),
                TextColumn::make('area.name')->searchable()->sortable(),
                TextColumn::make('driver.user.name')->label('Driver')->searchable(),
                TextColumn::make('study_period')->badge()->searchable(),
                TextColumn::make('service_type')->badge()->searchable(),
                TextColumn::make('application_status')->badge()->searchable(),
                TextColumn::make('payment_status')->badge()->searchable(),
                ImageColumn::make('landmark_image_path')->square(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('application_status')
                    ->options(ApplicationStatus::class),
                SelectFilter::make('payment_status')
                    ->options(PaymentStatus::class),
                SelectFilter::make('university_id')
                    ->label('University')
                    ->relationship('university', 'name'),
                SelectFilter::make('university_branch_id')
                    ->label('Branch')
                    ->relationship('branch', 'name'),
                SelectFilter::make('area_id')
                    ->label('Area')
                    ->relationship('area', 'name'),
                SelectFilter::make('driver_id')
                    ->label('Driver')
                    ->relationship('driver.user', 'name'),
                SelectFilter::make('study_period')
                    ->options([
                        'morning' => 'Morning',
                        'evening' => 'Evening',
                    ]),
                SelectFilter::make('service_type')
                    ->options([
                        'outbound' => 'Outbound',
                        'return' => 'Return',
                        'round_trip' => 'Round trip',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('approve')
                    ->visible(fn (Student $record) => $record->application_status !== ApplicationStatus::Approved)
                    ->action(fn (Student $record) => $record->update(['application_status' => ApplicationStatus::Approved]))
                    ->requiresConfirmation(),
                Action::make('reject')
                    ->color('danger')
                    ->form([
                        Textarea::make('rejection_reason')->required(),
                    ])
                    ->action(function (Student $record, array $data): void {
                        $record->update([
                            'application_status' => ApplicationStatus::Rejected,
                            'rejection_reason' => $data['rejection_reason'],
                        ]);
                    })
                    ->requiresConfirmation(),
                Action::make('mark_paid')
                    ->visible(fn (Student $record) => $record->payment_status !== PaymentStatus::Paid)
                    ->action(fn (Student $record) => $record->update(['payment_status' => PaymentStatus::Paid]))
                    ->requiresConfirmation(),
                Action::make('assign_driver')
                    ->form([
                        Select::make('driver_id')
                            ->options(fn () => Driver::query()->with('user')->orderBy('id')->get()->mapWithKeys(fn (Driver $driver) => [$driver->id => $driver->user?->name ?? ('Driver #'.$driver->id)]))
                            ->required(),
                    ])
                    ->action(function (Student $record, array $data): void {
                        $driver = Driver::query()->with('vehicle')->findOrFail($data['driver_id']);

                        if (! $driver->vehicle) {
                            Notification::make()->title('Driver has no vehicle assigned.')->danger()->send();
                            return;
                        }

                        $count = Student::query()->where('driver_id', $driver->id)->count();

                        if ($count >= $driver->vehicle->capacity) {
                            Notification::make()->title('Vehicle capacity reached.')->danger()->send();
                            return;
                        }

                        $record->update(['driver_id' => $driver->id]);
                    })
                    ->requiresConfirmation(),
                Action::make('change_driver')
                    ->label('Change Driver')
                    ->form([
                        Select::make('driver_id')
                            ->options(fn () => Driver::query()->with('user')->orderBy('id')->get()->mapWithKeys(fn (Driver $driver) => [$driver->id => $driver->user?->name ?? ('Driver #'.$driver->id)]))
                            ->required(),
                    ])
                    ->action(fn (Student $record, array $data) => $record->update(['driver_id' => $data['driver_id']]))
                    ->requiresConfirmation(),
                Action::make('suspend')
                    ->color('warning')
                    ->visible(fn (Student $record) => $record->application_status !== ApplicationStatus::Suspended)
                    ->action(fn (Student $record) => $record->update(['application_status' => ApplicationStatus::Suspended]))
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
