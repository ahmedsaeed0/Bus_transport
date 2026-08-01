<?php

namespace App\Filament\Resources\Students\Tables;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Student;
use App\Services\DriverAssigner;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label('الطالبة')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.phone')
                    ->label('رقم الهاتف')
                    ->searchable(),
                TextColumn::make('university.name')
                    ->label('الجامعة')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('branch.name')
                    ->label('فرع الجامعة')
                    ->searchable(),
                TextColumn::make('area.name')
                    ->label('منطقة السكن')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('driver.user.name')
                    ->label('السائق')
                    ->placeholder('لم يتم التعيين')
                    ->searchable(),
                TextColumn::make('service_type')
                    ->label('نوع الترحيل')
                    ->badge()
                    ->formatStateUsing(fn (ServiceType|string|null $state): string => $state instanceof ServiceType ? $state->getLabel() : (ServiceType::tryFrom((string) $state)?->getLabel() ?? '-')),
                TextColumn::make('application_status')
                    ->label('حالة الطلب')
                    ->badge()
                    ->color(fn ($state): string => match ($state instanceof ApplicationStatus ? $state->value : $state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected', 'suspended' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (ApplicationStatus|string|null $state): string => $state instanceof ApplicationStatus ? $state->getLabel() : (ApplicationStatus::tryFrom((string) $state)?->getLabel() ?? '-')),
                TextColumn::make('payment_status')
                    ->label('حالة الدفع')
                    ->badge()
                    ->color(fn ($state): string => match ($state instanceof PaymentStatus ? $state->value : $state) {
                        'paid' => 'success',
                        'deferred' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (PaymentStatus|string|null $state): string => $state instanceof PaymentStatus ? $state->getLabel() : (PaymentStatus::tryFrom((string) $state)?->getLabel() ?? '-')),
                ImageColumn::make('landmark_image_path')
                    ->label('صورة المعلم')
                    ->getStateUsing(fn (Student $record): ?string => $record->landmark_image_path
                        ? url(Storage::disk('public')->url($record->landmark_image_path))
                        : null)
                    ->checkFileExistence(false)
                    ->imageSize(48)
                    ->square(),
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
                SelectFilter::make('application_status')
                    ->label('حالة الطلب')
                    ->options(ApplicationStatus::class),
                SelectFilter::make('payment_status')
                    ->label('حالة الدفع')
                    ->options(PaymentStatus::class),
                SelectFilter::make('university_id')
                    ->label('الجامعة')
                    ->relationship('university', 'name'),
                SelectFilter::make('university_branch_id')
                    ->label('فرع الجامعة')
                    ->relationship('branch', 'name'),
                SelectFilter::make('area_id')
                    ->label('منطقة السكن')
                    ->relationship('area', 'name'),
                SelectFilter::make('driver_id')
                    ->label('السائق')
                    ->relationship('driver.user', 'name'),
                SelectFilter::make('service_type')
                    ->label('نوع الترحيل')
                    ->options(ServiceType::class),
                // القبول التلقائي قد يقبل الطلب دون سائق لو امتلأت سعة سائقي الجامعة
                Filter::make('approved_without_driver')
                    ->label('مقبول بدون سائق')
                    ->query(fn (Builder $query): Builder => $query
                        ->where('application_status', ApplicationStatus::Approved)
                        ->whereNull('driver_id')),
            ])
            ->recordActions([
                /*
                 | زرّان ظاهران خارج القائمة لأنهما الإجراء اليومي المتكرر:
                 | «قبول تلقائي» يقبل ويعيّن سائقًا من نفس الجامعة ويجعل الدفع آجلًا،
                 | و«دفع آجل» يحوّل حالة الدفع فقط دون لمس بقية البيانات.
                 */
                Action::make('auto_approve')
                    ->label('قبول تلقائي')
                    ->icon('heroicon-o-bolt')
                    ->color('success')
                    ->button()
                    ->visible(fn (Student $record): bool => $record->application_status !== ApplicationStatus::Approved)
                    ->requiresConfirmation()
                    ->modalHeading('قبول تلقائي')
                    ->modalDescription('سيتم قبول الطلب، وتعيين سائق متاح من نفس الجامعة، وتسجيل الدفع كآجل.')
                    ->modalSubmitActionLabel('نفّذ القبول')
                    ->action(function (Student $record): void {
                        if (! $record->university_id) {
                            Notification::make()->title('لا توجد جامعة محددة لهذه الطالبة.')->danger()->send();

                            return;
                        }

                        $driver = app(DriverAssigner::class)->pickFor($record);

                        if (! $driver) {
                            Notification::make()
                                ->title('لا يوجد سائق متاح')
                                ->body('لا يوجد سائق نشط لديه مركبة وسعة شاغرة في هذه الجامعة. أضف سائقًا أو استخدم القبول اليدوي.')
                                ->danger()
                                ->persistent()
                                ->send();

                            return;
                        }

                        $record->update([
                            'application_status' => ApplicationStatus::Approved,
                            'driver_id' => $driver->id,
                            'payment_status' => PaymentStatus::Deferred,
                            'rejection_reason' => null,
                        ]);

                        Notification::make()
                            ->title('تم القبول التلقائي')
                            ->body('السائق: '.($driver->user?->name ?? 'رقم '.$driver->id).' — الدفع مسجّل كآجل.')
                            ->success()
                            ->send();
                    }),
                Action::make('defer_payment')
                    ->label('دفع آجل')
                    ->icon('heroicon-o-clock')
                    ->color('warning')
                    ->button()
                    ->outlined()
                    ->visible(fn (Student $record): bool => $record->payment_status !== PaymentStatus::Deferred)
                    ->requiresConfirmation()
                    ->modalHeading('تحويل الدفع إلى آجل')
                    ->modalDescription('ستتمكن الطالبة من الركوب مع بقاء المبلغ مستحقًا عليها.')
                    ->modalSubmitActionLabel('تأكيد')
                    ->action(function (Student $record): void {
                        $record->update(['payment_status' => PaymentStatus::Deferred]);

                        Notification::make()->title('تم تحويل حالة الدفع إلى آجل.')->success()->send();
                    }),
                ActionGroup::make([
                    EditAction::make()
                        ->label('تعديل'),
                    Action::make('approve')
                        ->label('قبول يدوي (سائق + دفعة)')
                        ->color('success')
                        ->visible(fn (Student $record) => $record->application_status !== ApplicationStatus::Approved)
                        ->form([
                            Select::make('driver_id')
                                ->label('السائق')
                                ->options(fn (Student $record) => app(DriverAssigner::class)->optionsFor($record))
                                ->searchable()
                                ->required()
                                ->helperText('تظهر فقط سائقو نفس جامعة الطالبة.'),
                            TextInput::make('amount')
                                ->label('مبلغ الدفعة')
                                ->numeric()
                                ->minValue(0)
                                ->required(),
                            DatePicker::make('payment_date')
                                ->label('تاريخ الدفع')
                                ->default(now())
                                ->required(),
                            TextInput::make('payment_method')
                                ->label('طريقة الدفع')
                                ->default('نقداً'),
                            TextInput::make('reference_number')
                                ->label('رقم المرجع'),
                            Textarea::make('payment_notes')
                                ->label('ملاحظات الدفع')
                                ->columnSpanFull(),
                        ])
                        ->action(function (Student $record, array $data): void {
                            $driver = Driver::query()->with('vehicle')->findOrFail($data['driver_id']);

                            if (! $driver->hasCapacityFor($record->id)) {
                                Notification::make()->title('هذا السائق بلا مركبة أو سعته ممتلئة.')->danger()->send();

                                return;
                            }

                            DB::transaction(function () use ($record, $driver, $data): void {
                                $record->update([
                                    'application_status' => ApplicationStatus::Approved,
                                    'driver_id' => $driver->id,
                                    'payment_status' => PaymentStatus::Paid,
                                    'rejection_reason' => null,
                                ]);

                                Payment::query()->create([
                                    'student_id' => $record->id,
                                    'amount' => $data['amount'],
                                    'payment_date' => $data['payment_date'],
                                    'payment_method' => $data['payment_method'] ?? null,
                                    'reference_number' => $data['reference_number'] ?? null,
                                    'notes' => $data['payment_notes'] ?? null,
                                    'received_by' => auth()->id(),
                                ]);
                            });

                            Notification::make()->title('تم قبول الطلب وتعيين السائق وتسجيل الدفعة.')->success()->send();
                        })
                        ->modalHeading('قبول الطلب')
                        ->modalDescription('أكمل بيانات السائق والدفعة المالية داخل عملية الموافقة.')
                        ->modalSubmitActionLabel('قبول وتسجيل الدفعة'),
                    Action::make('reject')
                        ->label('رفض الطلب')
                        ->color('danger')
                        ->form([
                            Textarea::make('rejection_reason')
                                ->label('سبب الرفض')
                                ->required(),
                        ])
                        ->action(function (Student $record, array $data): void {
                            $record->update([
                                'application_status' => ApplicationStatus::Rejected,
                                'rejection_reason' => $data['rejection_reason'],
                            ]);
                        })
                        ->requiresConfirmation()
                        ->modalHeading('تأكيد رفض الطلب')
                        ->modalDescription('اكتب سبب الرفض قبل تأكيد العملية.'),
                    Action::make('mark_paid')
                        ->label('تحديد كمدفوع')
                        ->color('success')
                        ->visible(fn (Student $record) => $record->payment_status !== PaymentStatus::Paid)
                        ->action(fn (Student $record) => $record->update(['payment_status' => PaymentStatus::Paid]))
                        ->requiresConfirmation()
                        ->modalHeading('تأكيد الدفع')
                        ->modalDescription('هل تريد تغيير حالة الدفع إلى مدفوع؟'),
                    Action::make('mark_unpaid')
                        ->label('إرجاع لغير مدفوع')
                        ->color('gray')
                        ->visible(fn (Student $record) => $record->payment_status !== PaymentStatus::Unpaid)
                        ->action(fn (Student $record) => $record->update(['payment_status' => PaymentStatus::Unpaid]))
                        ->requiresConfirmation()
                        ->modalHeading('إرجاع حالة الدفع')
                        ->modalDescription('لن تظهر الطالبة في رحلات السائق بعد هذا التغيير.'),
                    Action::make('assign_driver')
                        ->label('تعيين سائق')
                        ->form([
                            Select::make('driver_id')
                                ->label('السائق')
                                ->options(fn (Student $record) => app(DriverAssigner::class)->optionsFor($record))
                                ->searchable()
                                ->required()
                                ->helperText('تظهر فقط سائقو نفس جامعة الطالبة.'),
                        ])
                        ->action(function (Student $record, array $data): void {
                            $driver = Driver::query()->with('vehicle')->findOrFail($data['driver_id']);

                            if (! $driver->hasCapacityFor($record->id)) {
                                Notification::make()->title('هذا السائق بلا مركبة أو سعته ممتلئة.')->danger()->send();

                                return;
                            }

                            $record->update(['driver_id' => $driver->id]);

                            Notification::make()->title('تم تعيين السائق.')->success()->send();
                        })
                        ->requiresConfirmation()
                        ->modalHeading('تأكيد تعيين السائق')
                        ->modalDescription('هل تريد تعيين هذا السائق للطالبة؟'),
                    Action::make('change_driver')
                        ->label('تغيير السائق')
                        ->form([
                            Select::make('driver_id')
                                ->label('السائق الجديد')
                                ->options(fn (Student $record) => app(DriverAssigner::class)->optionsFor($record))
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Student $record, array $data): void {
                            $driver = Driver::query()->with('vehicle')->findOrFail($data['driver_id']);

                            if (! $driver->hasCapacityFor($record->id)) {
                                Notification::make()->title('هذا السائق بلا مركبة أو سعته ممتلئة.')->danger()->send();

                                return;
                            }

                            $record->update(['driver_id' => $driver->id]);

                            Notification::make()->title('تم تغيير السائق.')->success()->send();
                        })
                        ->requiresConfirmation()
                        ->modalHeading('تأكيد تغيير السائق')
                        ->modalDescription('هل تريد تغيير السائق الحالي؟'),
                    Action::make('suspend')
                        ->label('تعليق الطلب')
                        ->color('warning')
                        ->visible(fn (Student $record) => $record->application_status !== ApplicationStatus::Suspended)
                        ->action(fn (Student $record) => $record->update(['application_status' => ApplicationStatus::Suspended]))
                        ->requiresConfirmation()
                        ->modalHeading('تأكيد تعليق الطلب')
                        ->modalDescription('هل تريد تعليق طلب هذه الطالبة؟'),
                ])
                    ->label('الإجراءات')
                    ->button(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('حذف المحدد'),
                ])->label('إجراءات جماعية'),
            ]);
    }
}
