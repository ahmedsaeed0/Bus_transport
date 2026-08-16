<?php

namespace App\Models;

use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class University extends Model
{
    protected static function booted(): void
    {
        static::saving(function (University $university): void {
            $university->deferred_payment = (bool) $university->auto_approve;
        });
    }

    protected $fillable = [
        'name',
        'transport_service',
        'available_service_types',
        'auto_approve',
        'deferred_payment',
        'automatic_intake_starts_at',
        'automatic_intake_ends_at',
        'is_active',
    ];

    protected $casts = [
        'transport_service' => ServiceType::class,
        'available_service_types' => 'array',
        'auto_approve' => 'boolean',
        'deferred_payment' => 'boolean',
        'automatic_intake_starts_at' => 'date',
        'automatic_intake_ends_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(UniversityBranch::class);
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function transportSchedules(): HasMany
    {
        return $this->hasMany(UniversityTransportSchedule::class)->orderBy('sort_order')->orderBy('id');
    }

    public function hasAutomaticIntakeAt(?\DateTimeInterface $date = null): bool
    {
        if (! $this->auto_approve) {
            return false;
        }

        $date = ($date ? now()->setTimestamp($date->getTimestamp()) : now())->startOfDay();

        return (! $this->automatic_intake_starts_at || $date->gte($this->automatic_intake_starts_at))
            && (! $this->automatic_intake_ends_at || $date->lte($this->automatic_intake_ends_at));
    }

    /** @return array<int, string> */
    public function allowedServiceTypes(): array
    {
        if ($this->relationLoaded('transportSchedules')) {
            $scheduledTypes = $this->transportSchedules
                ->where('is_active', true)
                ->pluck('service_type')
                ->map(fn (ServiceType|string $type): string => $type instanceof ServiceType ? $type->value : $type)
                ->unique()
                ->values()
                ->all();

            if ($scheduledTypes !== []) {
                return array_values(array_intersect(array_column(ServiceType::cases(), 'value'), $scheduledTypes));
            }
        }

        if (is_array($this->available_service_types) && $this->available_service_types !== []) {
            return array_values(array_intersect(
                array_column(ServiceType::cases(), 'value'),
                $this->available_service_types,
            ));
        }

        return match ($this->transport_service ?? ServiceType::RoundTrip) {
            ServiceType::Outbound => [ServiceType::Outbound->value],
            ServiceType::Return => [ServiceType::Return->value],
            ServiceType::RoundTrip => array_column(ServiceType::cases(), 'value'),
        };
    }
}
