<?php

namespace App\Filament\Resources\Universities\Schemas;

use App\Filament\Forms\BranchLocationFields;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UniversityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('اسم الجامعة')->required()->columnSpanFull(),
            CheckboxList::make('available_service_types')
                ->label('خدمات الترحيل المتاحة')
                ->options([
                    'outbound' => 'ذهاب فقط',
                    'return' => 'عودة فقط',
                    'round_trip' => 'ذهاب وعودة',
                ])
                ->default(['outbound', 'return', 'round_trip'])
                ->required()
                ->minItems(1)
                ->columns(3)
                ->helperText('هذه الخيارات هي التي ستظهر للطالبة بعد اختيار الجامعة.'),
            Section::make('مواعيد الترحيل')
                ->description('أضف أكثر من موعد للجامعة. الطالبة تختار موعدًا واحدًا كاملًا عند التقديم.')
                ->schema([
                    Repeater::make('transportSchedules')
                        ->label('المواعيد المتاحة')
                        ->relationship()
                        ->schema([
                            Select::make('service_type')
                                ->label('نوع الخدمة')
                                ->options([
                                    'outbound' => 'ذهاب فقط',
                                    'return' => 'عودة فقط',
                                    'round_trip' => 'ذهاب وعودة',
                                ])
                                ->required()
                                ->live(),
                            TextInput::make('label')
                                ->label('اسم اختياري')
                                ->placeholder('مثال: الفترة الصباحية')
                                ->maxLength(255),
                            TimePicker::make('outbound_time')
                                ->label('وقت الذهاب')
                                ->seconds(false)
                                ->required(fn (Get $get): bool => in_array($get('service_type'), ['outbound', 'round_trip'], true))
                                ->visible(fn (Get $get): bool => in_array($get('service_type'), ['outbound', 'round_trip'], true)),
                            TimePicker::make('return_time')
                                ->label('وقت العودة')
                                ->seconds(false)
                                ->required(fn (Get $get): bool => in_array($get('service_type'), ['return', 'round_trip'], true))
                                ->visible(fn (Get $get): bool => in_array($get('service_type'), ['return', 'round_trip'], true)),
                            Toggle::make('is_active')
                                ->label('موعد مفعّل')
                                ->default(true),
                        ])
                        ->columns(2)
                        ->orderColumn('sort_order')
                        ->addActionLabel('إضافة موعد ترحيل')
                        ->columnSpanFull(),
                ])->columnSpanFull(),
            Section::make('سياسة استقبال الطلبات')
                ->description('تُطبّق على الطلبات المقدمة خلال الفترة المحددة فقط.')
                ->schema([
                    Toggle::make('auto_approve')
                        ->label('القبول التلقائي مع الدفع الآجل')
                        ->default(false)->live()
                        ->helperText('يُقبل الطلب تلقائيًا ويبدأ بدفع آجل. اتركي التاريخين فارغين ليعمل طوال الوقت.'),
                    DatePicker::make('automatic_intake_starts_at')
                        ->label('بداية فترة التسجيل')
                        ->requiredWith('automatic_intake_ends_at')
                        ->visible(fn (Get $get): bool => (bool) $get('auto_approve')),
                    DatePicker::make('automatic_intake_ends_at')
                        ->label('نهاية فترة التسجيل')
                        ->requiredWith('automatic_intake_starts_at')
                        ->afterOrEqual('automatic_intake_starts_at')
                        ->visible(fn (Get $get): bool => (bool) $get('auto_approve')),
                ])->columns(2)->columnSpanFull(),
            Section::make('فروع الجامعة')
                ->description('أضف الجامعة وفروعها واحفظها معًا من نفس الصفحة.')
                ->schema([
                    Repeater::make('branches')
                        ->label('الفروع')->relationship()
                        ->schema(BranchLocationFields::components())
                        ->columns(2)->addActionLabel('إضافة فرع')->columnSpanFull(),
                ])->columnSpanFull(),
            Toggle::make('is_active')
                ->label('مفعّلة')->default(true)
                ->helperText('الجامعات غير المفعّلة لا تظهر للطالبات عند التقديم.')
                ->columnSpanFull(),
        ]);
    }
}
