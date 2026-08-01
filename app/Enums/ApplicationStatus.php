<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ApplicationStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::Pending => 'في انتظار الموافقة',
            self::Approved => 'تمت الموافقة',
            self::Rejected => 'مرفوض',
            self::Suspended => 'معلق',
        };
    }
}
