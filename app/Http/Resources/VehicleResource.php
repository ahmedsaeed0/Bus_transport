<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plate_number' => $this->plate_number,
            'vehicle_type' => $this->vehicle_type,
            'color' => $this->color,
            'capacity' => $this->capacity,
            'status' => $this->status,
        ];
    }
}
