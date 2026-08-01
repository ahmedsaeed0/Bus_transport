<?php

namespace App\Filament\Widgets;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentTripStatus;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('الطالبات', Student::count()),
            Stat::make('طلبات قيد المراجعة', Student::where('application_status', ApplicationStatus::Pending)->count()),
            Stat::make('اشتراكات مدفوعة', Student::where('payment_status', PaymentStatus::Paid)->count()),
            Stat::make('دفع آجل', Student::where('payment_status', PaymentStatus::Deferred)->count())
                ->description('طالبات تركب والمبلغ مستحق')
                ->color('warning'),
            Stat::make('المدفوعات', Payment::count()),
            Stat::make('تحديثات الرحلات', StudentTripStatus::count()),
        ];
    }
}
