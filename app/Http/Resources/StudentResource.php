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
            // مواعيد الترحيل صارت خاصية للجامعة بدلًا من جدول الفترات الملغى
            'university_schedule' => $this->university ? [
                'outbound_time' => $this->university->outbound_time?->format('H:i'),
                'return_time' => $this->university->return_time?->format('H:i'),
            ] : null,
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
            'service_type' => $this->service_type,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'landmark_image_path' => $this->landmark_image_path,
            'notes' => $this->notes,
            'application_status' => $this->application_status,
            'rejection_reason' => $this->rejection_reason,
            'payment_status' => $this->payment_status,
            'distance_km' => $this->when(isset($this->distance_km), fn () => round((float) $this->distance_km, 2)),
            'route' => $this->when(isset($this->route), fn () => $this->route),
            'current_trip_status' => $this->whenLoaded('tripStatuses', fn () => $this->tripStatuses->first()?->status?->value ?? $this->tripStatuses->first()?->status),
        ];
    }
}
