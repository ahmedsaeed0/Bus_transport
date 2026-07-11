<?php

namespace App\Filament\Widgets;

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
            Stat::make('Students', Student::count()),
            Stat::make('Pending', Student::where('application_status', 'pending')->count()),
            Stat::make('Paid', Student::where('payment_status', 'paid')->count()),
            Stat::make('Payments', Payment::count()),
            Stat::make('Trip Updates', StudentTripStatus::count()),
        ];
    }
}
