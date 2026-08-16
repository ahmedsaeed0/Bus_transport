<?php

namespace App\Models;

use App\Enums\TripDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TripRun extends Model
{
    protected $fillable = [
        'driver_id', 'university_id', 'university_branch_id', 'transport_schedule_id',
        'schedule_key', 'transport_schedule_ids', 'trip_date', 'direction', 'scheduled_time',
        'status', 'started_at', 'completed_at',
    ];

    protected $attributes = ['status' => 'scheduled'];

    protected function casts(): array
    {
        return [
            'trip_date' => 'date',
            'direction' => TripDirection::class,
            'transport_schedule_ids' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(UniversityBranch::class, 'university_branch_id');
    }

    public function transportSchedule(): BelongsTo
    {
        return $this->belongsTo(UniversityTransportSchedule::class);
    }

    public function studentStatuses(): HasMany
    {
        return $this->hasMany(StudentTripStatus::class);
    }
}
