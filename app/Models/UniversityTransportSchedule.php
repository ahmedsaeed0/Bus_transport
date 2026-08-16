<?php

namespace App\Models;

use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UniversityTransportSchedule extends Model
{
    protected static function booted(): void
    {
        static::saving(function (UniversityTransportSchedule $schedule): void {
            if ($schedule->service_type === ServiceType::Outbound) {
                $schedule->return_time = null;
            }

            if ($schedule->service_type === ServiceType::Return) {
                $schedule->outbound_time = null;
            }
        });
    }

    protected $fillable = [
        'university_id',
        'service_type',
        'label',
        'outbound_time',
        'return_time',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'service_type' => ServiceType::class,
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'transport_schedule_id');
    }

    public function displayName(): string
    {
        $times = match ($this->service_type) {
            ServiceType::Outbound => 'ذهاب '.$this->formatTime($this->outbound_time),
            ServiceType::Return => 'عودة '.$this->formatTime($this->return_time),
            ServiceType::RoundTrip => 'ذهاب '.$this->formatTime($this->outbound_time).' - عودة '.$this->formatTime($this->return_time),
        };

        return $this->label ? $this->label.' — '.$times : $times;
    }

    private function formatTime(?string $time): string
    {
        if (! $time) {
            return 'غير محدد';
        }

        [$hour, $minute] = array_map('intval', explode(':', $time));

        return sprintf('%d:%02d %s', (($hour + 11) % 12) + 1, $minute, $hour < 12 ? 'ص' : 'م');
    }
}
