<?php

namespace App\Filament\Resources\Universities\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UniversityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('اسم الجامعة')
                    ->required()
                    ->columnSpanFull(),
                TimePicker::make('outbound_time')
                    ->label('وقت الذهاب')
                    ->seconds(false)
                    ->helperText('موعد انطلاق الترحيل من السكن إلى الجامعة.'),
                TimePicker::make('return_time')
                    ->label('وقت العودة')
                    ->seconds(false)
                    ->helperText('موعد انطلاق الترحيل من الجامعة إلى السكن.'),
                Section::make('سياسة استقبال الطلبات')
                    ->description('تُطبَّق تلقائيًا على كل طلب جديد يصل لهذه الجامعة.')
                    ->schema([
                        Toggle::make('auto_approve')
                            ->label('قبول تلقائي')
                            ->default(false)
                            ->helperText('أي طالبة تقدّم على هذه الجامعة تُقبل فورًا، ويُسنَد لها سائق من سائقي الجامعة تلقائيًا (الأقل حملًا). لو لم يوجد سائق بسعة شاغرة يبقى الطلب مقبولًا بلا سائق لتُسنده الإدارة.'),
                        Toggle::make('deferred_payment')
                            ->label('دفع آجل')
                            ->default(false)
                            ->helperText('الطلبات الجديدة تبدأ بحالة «دفع آجل» بدل «غير مدفوع»، فتستطيع الطالبة الركوب مع بقاء المبلغ مستحقًا.'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('مفعّلة')
                    ->default(true)
                    ->helperText('الجامعات غير المفعّلة لا تظهر للطالبات عند التقديم.')
                    ->columnSpanFull(),
            ]);
    }
}
