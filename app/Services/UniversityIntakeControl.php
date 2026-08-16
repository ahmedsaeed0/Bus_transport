<?php

namespace App\Services;

use App\Models\University;

class UniversityIntakeControl
{
    public function isEnabledUnconditionallyForAll(): bool
    {
        return University::query()->exists()
            && ! University::query()->where(function ($query): void {
                $query->where('auto_approve', false)
                    ->orWhere('deferred_payment', false)
                    ->orWhereNotNull('automatic_intake_starts_at')
                    ->orWhereNotNull('automatic_intake_ends_at');
            })->exists();
    }

    public function enableForAll(): void
    {
        University::query()->update([
            'auto_approve' => true,
            'deferred_payment' => true,
            'automatic_intake_starts_at' => null,
            'automatic_intake_ends_at' => null,
        ]);
    }

    public function disableForAll(): void
    {
        University::query()->update([
            'auto_approve' => false,
            'deferred_payment' => false,
            'automatic_intake_starts_at' => null,
            'automatic_intake_ends_at' => null,
        ]);
    }
}
