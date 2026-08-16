<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'university_id',
        'university_branch_id',
        'area_id',
        'driver_id',
        'service_type',
        'transport_schedule_id',
        'address',
        'latitude',
        'longitude',
        'landmark_image_path',
        'notes',
        'application_status',
        'rejection_reason',
        'payment_status',
    ];

    protected $casts = [
        'service_type' => ServiceType::class,
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'application_status' => ApplicationStatus::class,
        'payment_status' => PaymentStatus::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
        return $this->belongsTo(UniversityTransportSchedule::class, 'transport_schedule_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function tripStatuses(): HasMany
    {
        return $this->hasMany(StudentTripStatus::class);
    }
}
