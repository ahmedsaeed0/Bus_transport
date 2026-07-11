<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user?->name,
            'phone' => $this->user?->phone,
            'university' => $this->university?->name,
            'branch' => $this->branch?->name,
            'area' => $this->area?->name,
            'driver' => $this->whenLoaded('driver', fn () => [
                'id' => $this->driver?->id,
                'name' => $this->driver?->user?->name,
                'phone' => $this->driver?->user?->phone,
                'vehicle' => $this->driver?->vehicle ? [
                    'plate_number' => $this->driver->vehicle->plate_number,
                    'vehicle_type' => $this->driver->vehicle->vehicle_type,
                    'color' => $this->driver->vehicle->color,
                ] : null,
            ]),
            'study_period' => $this->study_period,
            'service_type' => $this->service_type,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'landmark_image_path' => $this->landmark_image_path,
            'notes' => $this->notes,
            'application_status' => $this->application_status,
            'rejection_reason' => $this->rejection_reason,
            'payment_status' => $this->payment_status,
        ];
    }
}
