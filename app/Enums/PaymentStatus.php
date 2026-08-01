<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasLabel
{
    case Paid = 'paid';
    case Unpaid = 'unpaid';
    case Deferred = 'deferred';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Paid => 'مدفوع',
            self::Unpaid => 'غير مدفوع',
            self::Deferred => 'دفع آجل',
        };
    }

    /**
     * الحالات التي تسمح للطالبة بالركوب: مدفوع أو دفع آجل.
     * تُستخدم في فلترة طالبات السائق وفي التحقق قبل تحديث حالة الرحلة.
     *
     * @return array<int, string>
     */
    public static function ridingValues(): array
    {
        return [self::Paid->value, self::Deferred->value];
    }
}
