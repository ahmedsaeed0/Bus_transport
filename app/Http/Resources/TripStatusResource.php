<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripStatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'driver_id' => $this->driver_id,
            'trip_date' => $this->trip_date?->toDateString(),
            'direction' => $this->direction,
            'period' => $this->period,
            'status' => $this->status,
            'notes' => $this->notes,
            'updated_by' => $this->updater?->name,
        ];
    }
}
