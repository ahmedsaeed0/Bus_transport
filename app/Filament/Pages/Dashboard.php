<?php

namespace App\Filament\Pages;

use App\Services\UniversityIntakeControl;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected function getHeaderActions(): array
    {
        $enabled = (new UniversityIntakeControl)->isEnabledUnconditionallyForAll();

        return [
            Action::make('toggleAutomaticIntake')
                ->label($enabled
                    ? 'إيقاف القبول التلقائي والدفع الآجل للجميع'
                    : 'تشغيل القبول التلقائي والدفع الآجل للجميع')
                ->color($enabled ? 'danger' : 'success')
                ->icon($enabled ? 'heroicon-o-pause' : 'heroicon-o-play')
                ->requiresConfirmation()
                ->modalHeading($enabled ? 'إيقاف الميزة لكل الجامعات؟' : 'تشغيل الميزة لكل الجامعات؟')
                ->modalDescription($enabled
                    ? 'سيتم إيقاف القبول التلقائي والدفع الآجل وإلغاء الفترات المسجلة لكل الجامعات.'
                    : 'سيتم تشغيل القبول التلقائي والدفع الآجل بلا فترة زمنية لكل الجامعات وإلغاء القيم القديمة.')
                ->action(function (UniversityIntakeControl $control) use ($enabled): void {
                    if ($enabled) {
                        $control->disableForAll();
                    } else {
                        $control->enableForAll();
                    }

                    Notification::make()
                        ->title($enabled
                            ? 'تم إيقاف القبول التلقائي والدفع الآجل لكل الجامعات'
                            : 'تم تشغيل القبول التلقائي والدفع الآجل بلا تاريخ لكل الجامعات')
                        ->success()
                        ->send();

                    $this->redirect(static::getUrl());
                }),
        ];
    }
}
