<?php

namespace App\Http\Resources;

use App\Enums\ServiceType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UniversityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'available_service_types' => $this->allowedServiceTypes(),
            'service_type_options' => collect($this->allowedServiceTypes())
                ->map(fn (string $type): array => [
                    'value' => $type,
                    'label' => ServiceType::from($type)->getLabel(),
                ])->values(),
            'transport_schedules' => $this->whenLoaded('transportSchedules', fn () => $this->transportSchedules->map(fn ($schedule): array => [
                'id' => $schedule->id,
                'service_type' => $schedule->service_type->value,
                'label' => $schedule->label,
                'outbound_time' => $schedule->outbound_time,
                'return_time' => $schedule->return_time,
                'display_name' => $schedule->displayName(),
            ])->values()),
            'branches' => $this->whenLoaded('branches', fn () => $this->branches->map(fn ($branch): array => [
                'id' => $branch->id,
                'name' => $branch->name,
                'address' => $branch->address,
                'latitude' => $branch->latitude,
                'longitude' => $branch->longitude,
            ])->values()),
        ];
    }
}
