<?php

namespace App\Models;

use App\Enums\TripDirection;
use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentTripStatus extends Model
{
    protected $fillable = [
        'student_id',
        'trip_run_id',
        'driver_id',
        'trip_date',
        'direction',
        'status',
        'notes',
        'updated_by',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'direction' => TripDirection::class,
        'status' => TripStatus::class,
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function tripRun(): BelongsTo
    {
        return $this->belongsTo(TripRun::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
