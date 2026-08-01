<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Models\Student;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('الطالبة')
                    ->options(fn () => Student::query()
                        ->with('user')
                        ->latest('id')
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Student $student) => [$student->id => self::studentLabel($student)]))
                    ->getSearchResultsUsing(fn (string $search): array => Student::query()
                        ->with('user')
                        ->whereHas('user', fn ($query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%"))
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Student $student) => [$student->id => self::studentLabel($student)])
                        ->all())
                    ->getOptionLabelUsing(fn ($value): ?string => ($student = Student::query()->with('user')->find($value))
                        ? self::studentLabel($student)
                        : null)
                    ->searchable()
                    ->required(),
                TextInput::make('amount')
                    ->label('المبلغ')
                    ->required()
                    ->numeric(),
                DatePicker::make('payment_date')
                    ->label('تاريخ الدفع')
                    ->required(),
                TextInput::make('payment_method')
                    ->label('طريقة الدفع'),
                TextInput::make('reference_number')
                    ->label('رقم المرجع'),
                Textarea::make('notes')
                    ->label('ملاحظات')
                    ->columnSpanFull(),
                Select::make('received_by')
                    ->label('استلمها')
                    ->options(fn () => User::query()
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
            ]);
    }

    private static function studentLabel(Student $student): string
    {
        $name = $student->user?->name ?: "طالبة رقم {$student->id}";
        $phone = $student->user?->phone;

        return $phone ? "{$name} - {$phone}" : $name;
    }
}
