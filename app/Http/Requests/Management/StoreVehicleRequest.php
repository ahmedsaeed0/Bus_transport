<?php

namespace App\Http\Requests\Management;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'driver_id' => ['required', 'integer', 'exists:drivers,id', 'unique:vehicles,driver_id'],
            'plate_number' => ['required', 'string', 'max:255'],
            'vehicle_type' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', 'max:255'],
            'capacity' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'status' => ['sometimes', 'in:active,inactive'],
        ];
    }
}
